document.addEventListener('keydown', function(e) {
    if (e.key === 'Tab') {
        e.preventDefault();
        
        // Get all focusable elements within the page content
        const focusableElements = document.querySelectorAll(
            'input:not([tabindex="-1"]), select:not([tabindex="-1"]), button:not([tabindex="-1"]), textarea:not([tabindex="-1"])'
        );
        
        const focusableArray = Array.from(focusableElements);
        const currentIndex = focusableArray.indexOf(document.activeElement);
        
        if (e.shiftKey) {
            // Shift+Tab - go to previous element
            const prevIndex = currentIndex <= 0 ? focusableArray.length - 1 : currentIndex - 1;
            focusableArray[prevIndex].focus();
        } else {
            // Tab - go to next element
            if (currentIndex >= focusableArray.length - 1) {
                // If we're at the last element, check if it's a delete button
                if (document.activeElement.classList.contains('delete-btn')) {
                    addRow();
                    // Focus on the first input of the new row
                    setTimeout(() => {
                        const newRow = document.querySelector('.item-table tbody tr:last-child');
                        const firstInput = newRow.querySelector('.barcode-input');
                        if (firstInput) firstInput.focus();
                    }, 10);
                } else {
                    focusableArray[0].focus();
                }
            } else {
                const nextIndex = currentIndex + 1;
                focusableArray[nextIndex].focus();
            }
        }
    }
});