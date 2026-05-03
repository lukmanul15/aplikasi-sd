/**
 * Face Descriptor Validator
 * Utility to validate face descriptors before matching
 */

class FaceDescriptorValidator {
    /**
     * Validates a face descriptor
     * @param {Float32Array} descriptor - The descriptor to validate
     * @returns {boolean} - True if valid, false otherwise
     */
    static isValid(descriptor) {
        // Check if descriptor exists
        if (!descriptor) return false;
        
        // Check if descriptor is an array or Float32Array
        if (!Array.isArray(descriptor) && !(descriptor instanceof Float32Array)) return false;
        
        // Check if descriptor has the correct length (128 for face-api.js)
        if (descriptor.length !== 128) return false;
        
        // Check if descriptor contains only numbers
        for (let i = 0; i < descriptor.length; i++) {
            if (typeof descriptor[i] !== 'number' || isNaN(descriptor[i])) return false;
        }
        
        return true;
    }
    
    /**
     * Validates a labeled face descriptor
     * @param {Object} labeledDescriptor - The labeled descriptor to validate
     * @returns {boolean} - True if valid, false otherwise
     */
    static isValidLabeled(labeledDescriptor) {
        // Check if labeled descriptor exists and has the correct structure
        if (!labeledDescriptor || !labeledDescriptor.descriptors || !Array.isArray(labeledDescriptor.descriptors)) {
            return false;
        }
        
        // Check if all descriptors are valid
        for (const descriptor of labeledDescriptor.descriptors) {
            if (!this.isValid(descriptor)) return false;
        }
        
        return true;
    }
    
    /**
     * Creates a safe face matcher that handles invalid descriptors
     * @param {Array} labeledDescriptors - Array of labeled descriptors
     * @param {number} distanceThreshold - Distance threshold for matching
     * @returns {Object} - A face matcher object with safe matching
     */
    static createSafeMatcher(labeledDescriptors, distanceThreshold = 0.6) {
        // Filter out invalid labeled descriptors
        const validLabeledDescriptors = labeledDescriptors.filter(ld => 
            this.isValidLabeled(ld)
        );
        
        // If no valid descriptors, return a dummy matcher
        if (validLabeledDescriptors.length === 0) {
            return {
                findBestMatch: (queryDescriptor) => {
                    return { label: 'unknown', distance: 1.0 };
                }
            };
        }
        
        // Create a face matcher with the valid descriptors
        const faceMatcher = new faceapi.FaceMatcher(validLabeledDescriptors, distanceThreshold);
        
        // Return a wrapper that handles invalid query descriptors
        return {
            findBestMatch: (queryDescriptor) => {
                if (!this.isValid(queryDescriptor)) {
                    return { label: 'unknown', distance: 1.0 };
                }
                return faceMatcher.findBestMatch(queryDescriptor);
            }
        };
    }
}