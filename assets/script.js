/* --- event-manager/assets/script.js --- */

document.addEventListener('DOMContentLoaded', () => {
    
    // 1. Auto-Dismiss Flash Messages
    // This finds any success or error messages and smoothly fades them out after 4 seconds
    const flashMessages = document.querySelectorAll('.message, .error');
    
    flashMessages.forEach(message => {
        setTimeout(() => {
            message.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
            message.style.opacity = '0';
            message.style.transform = 'translateY(-10px)';
            
            // Remove the element from the DOM completely after the fade animation
            setTimeout(() => {
                message.remove();
            }, 600);
        }, 4000); // 4000 milliseconds = 4 seconds
    });


    // 2. Prevent Selecting Past Dates for New Events
    // If we are on the dashboard and there is a date input, set its minimum value to RIGHT NOW
    const dateInput = document.querySelector('input[type="datetime-local"]');
    
    if (dateInput) {
        const now = new Date();
        // Adjust for local timezone offset so the minimum time is exactly current local time
        now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
        
        // Format to YYYY-MM-DDTHH:MM which is required by the datetime-local input
        const formattedNow = now.toISOString().slice(0, 16);
        
        // Set the minimum selectable date
        dateInput.min = formattedNow;
    }

    // 3. Smooth Button Click Effect
    // Adds a tiny ripple/press effect to all buttons for better tactile feedback
    const buttons = document.querySelectorAll('button');
    buttons.forEach(btn => {
        btn.addEventListener('mousedown', () => {
            btn.style.transform = 'scale(0.95)';
        });
        btn.addEventListener('mouseup', () => {
            btn.style.transform = 'scale(1)';
        });
        btn.addEventListener('mouseleave', () => {
            btn.style.transform = 'scale(1)'; // Reset if they drag their mouse off the button
        });
    });
});