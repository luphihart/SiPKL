import { FaceDetector, FaceLandmarker, FilesetResolver } from '@mediapipe/tasks-vision';

/**
 * Self-hosted client-side face detector & optional blink/smile liveness guard
 * powered by Google MediaPipe Tasks Vision (runs 100% locally in browser).
 */
export async function createFaceGuard(options = {}) {
    const livenessMode = options.livenessMode || 'none';
    const needsLiveness = livenessMode !== 'none';
    const wasmUrl = options.wasmUrl || '/vendor/mediapipe/wasm';
    const detectorModelUrl = options.detectorModelUrl || '/vendor/mediapipe/models/blaze_face_short_range.tflite';
    const landmarkerModelUrl = options.landmarkerModelUrl || '/vendor/mediapipe/models/face_landmarker.task';

    const vision = await FilesetResolver.forVisionTasks(wasmUrl);

    let detector = null;
    let landmarker = null;

    const createWithFallback = async (factory) => {
        try {
            return await factory('GPU');
        } catch {
            return await factory('CPU');
        }
    };

    if (needsLiveness) {
        landmarker = await createWithFallback((delegate) =>
            FaceLandmarker.createFromOptions(vision, {
                baseOptions: { modelAssetPath: landmarkerModelUrl, delegate },
                runningMode: 'VIDEO',
                numFaces: 2,
                outputFaceBlendshapes: true,
                minFaceDetectionConfidence: 0.55,
                minFacePresenceConfidence: 0.55,
                minTrackingConfidence: 0.5,
            })
        );
    } else {
        detector = await createWithFallback((delegate) =>
            FaceDetector.createFromOptions(vision, {
                baseOptions: { modelAssetPath: detectorModelUrl, delegate },
                runningMode: 'VIDEO',
                minDetectionConfidence: 0.55,
            })
        );
    }

    // Liveness state machine (prevents false positives on static photos)
    let sawEyesOpen = false;
    let sawBlinkPeak = false;
    let blinkDetected = false;
    let smileFrames = 0;
    let smileDetected = false;

    const resetLiveness = () => {
        sawEyesOpen = false;
        sawBlinkPeak = false;
        blinkDetected = false;
        smileFrames = 0;
        smileDetected = false;
    };

    const getBlendshape = (categories, name) => {
        const found = categories.find((c) => c.categoryName === name);
        return found ? found.score : 0;
    };

    const computeBoxFromLandmarks = (landmarks) => {
        let minX = 1, minY = 1, maxX = 0, maxY = 0;
        for (const pt of landmarks) {
            if (pt.x < minX) minX = pt.x;
            if (pt.y < minY) minY = pt.y;
            if (pt.x > maxX) maxX = pt.x;
            if (pt.y > maxY) maxY = pt.y;
        }
        return {
            x: Math.max(0, minX),
            y: Math.max(0, minY),
            width: Math.max(0, maxX - minX),
            height: Math.max(0, maxY - minY),
        };
    };

    const evaluateLiveness = (categories) => {
        const blinkAvg = (getBlendshape(categories, 'eyeBlinkLeft') + getBlendshape(categories, 'eyeBlinkRight')) / 2;
        const smileAvg = (getBlendshape(categories, 'mouthSmileLeft') + getBlendshape(categories, 'mouthSmileRight')) / 2;

        // Kedip mata: mata terbuka -> tertutup rapat -> terbuka kembali
        if (!blinkDetected) {
            if (!sawEyesOpen && blinkAvg < 0.25) {
                sawEyesOpen = true;
            } else if (sawEyesOpen && !sawBlinkPeak && blinkAvg >= 0.42) {
                sawBlinkPeak = true;
            } else if (sawBlinkPeak && blinkAvg < 0.28) {
                blinkDetected = true;
            }
        }

        // Senyum: tahan minimal 2 frame berturut-turut
        if (!smileDetected) {
            if (smileAvg >= 0.42) {
                smileFrames += 1;
                if (smileFrames >= 2) {
                    smileDetected = true;
                }
            } else {
                smileFrames = 0;
            }
        }

        if (livenessMode === 'blink') return blinkDetected;
        if (livenessMode === 'smile') return smileDetected;
        return blinkDetected || smileDetected;
    };

    const detect = (videoEl, timestampMs) => {
        if (!videoEl || videoEl.readyState < 2 || !videoEl.videoWidth || !videoEl.videoHeight) {
            return {
                faceCount: 0,
                box: null,
                tooSmall: false,
                livenessPassed: !needsLiveness,
                blinkDetected,
                smileDetected,
                ready: false,
            };
        }

        const vw = videoEl.videoWidth;
        const vh = videoEl.videoHeight;

        if (needsLiveness && landmarker) {
            const res = landmarker.detectForVideo(videoEl, timestampMs);
            const faces = res.faceLandmarks || [];
            const faceCount = faces.length;

            if (faceCount !== 1) {
                return {
                    faceCount,
                    box: faceCount > 0 ? computeBoxFromLandmarks(faces[0]) : null,
                    tooSmall: false,
                    livenessPassed: false,
                    blinkDetected,
                    smileDetected,
                    ready: false,
                };
            }

            const box = computeBoxFromLandmarks(faces[0]);
            const tooSmall = box.width < 0.14 || box.height < 0.18;
            const categories = res.faceBlendshapes?.[0]?.categories || [];
            const livenessPassed = !tooSmall && evaluateLiveness(categories);

            return {
                faceCount: 1,
                box,
                tooSmall,
                livenessPassed,
                blinkDetected,
                smileDetected,
                ready: !tooSmall && livenessPassed,
            };
        }

        if (detector) {
            const res = detector.detectForVideo(videoEl, timestampMs);
            const detections = res.detections || [];
            const faceCount = detections.length;

            if (faceCount !== 1) {
                const firstBb = detections[0]?.boundingBox;
                return {
                    faceCount,
                    box: firstBb
                        ? {
                              x: firstBb.originX / vw,
                              y: firstBb.originY / vh,
                              width: firstBb.width / vw,
                              height: firstBb.height / vh,
                          }
                        : null,
                    tooSmall: false,
                    livenessPassed: true,
                    blinkDetected: false,
                    smileDetected: false,
                    ready: false,
                };
            }

            const bb = detections[0].boundingBox;
            const box = {
                x: Math.max(0, bb.originX / vw),
                y: Math.max(0, bb.originY / vh),
                width: Math.min(1, bb.width / vw),
                height: Math.min(1, bb.height / vh),
            };
            const tooSmall = box.width < 0.14 || box.height < 0.18;

            return {
                faceCount: 1,
                box,
                tooSmall,
                livenessPassed: true,
                blinkDetected: false,
                smileDetected: false,
                ready: !tooSmall,
            };
        }

        return {
            faceCount: 0,
            box: null,
            tooSmall: false,
            livenessPassed: !needsLiveness,
            blinkDetected: false,
            smileDetected: false,
            ready: false,
        };
    };

    const dispose = () => {
        try {
            detector?.close();
            landmarker?.close();
        } catch {
            // ignore
        }
    };

    return {
        detect,
        resetLiveness,
        dispose,
        livenessMode,
    };
}
