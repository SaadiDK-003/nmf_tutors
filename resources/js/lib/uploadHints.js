/**
 * Keep labels aligned with config/nmf.php uploads via shared Inertia `uploadLimits`.
 * Fallbacks match the current defaults (10 MB documents, 5 MB images).
 */

export function documentMaxLabel(uploadLimits) {
    return uploadLimits?.document_max_label || '10 MB';
}

export function imageMaxLabel(uploadLimits) {
    return uploadLimits?.image_max_label || '5 MB';
}

export function cmsImageMaxLabel(uploadLimits) {
    return uploadLimits?.cms_image_max_label || '8 MB';
}

export function documentUploadHint(uploadLimits) {
    return `PDF, Office, text, or image — max about ${documentMaxLabel(uploadLimits)}.`;
}

export function attachmentUploadHint(uploadLimits) {
    return `Optional file — PDF, Office, text, or image, max about ${documentMaxLabel(uploadLimits)}.`;
}

export function cvUploadHint(uploadLimits) {
    return `PDF or Word — max about ${documentMaxLabel(uploadLimits)}.`;
}

export function imageUploadHint(uploadLimits) {
    return `JPG, PNG, or WebP — max about ${imageMaxLabel(uploadLimits)}.`;
}

export function resourceUploadHint(uploadLimits) {
    return `PDF, Office, text, or image — max about ${documentMaxLabel(uploadLimits)}.`;
}

export function customFileUploadHint(uploadLimits) {
    return `Supported file — max about ${documentMaxLabel(uploadLimits)}.`;
}
