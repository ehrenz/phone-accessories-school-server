document.addEventListener('DOMContentLoaded', function() {
    const searchTrigger = document.getElementById('search-trigger');
    const searchContainer = document.getElementById('header-search-form');
    const searchInput = document.getElementById('search-input');

    function clampNumberInput(input) {
        if (!input || input.type !== 'number') {
            return;
        }

        const value = Number(input.value);
        const min = input.min !== '' ? Number(input.min) : null;
        const max = input.max !== '' ? Number(input.max) : null;

        if (input.value === '') {
            return;
        }

        if (!Number.isFinite(value)) {
            input.value = min !== null ? min : 0;
            return;
        }

        if (min !== null && value < min) {
            input.value = min;
        }

        if (max !== null && value > max) {
            input.value = max;
        }
    }

    document.querySelectorAll('input[type="number"]').forEach(function(input) {
        input.addEventListener('input', function() {
            clampNumberInput(input);
        });

        input.addEventListener('blur', function() {
            clampNumberInput(input);
        });

        input.addEventListener('wheel', function(event) {
            if (document.activeElement === input) {
                event.preventDefault();
            }
        }, { passive: false });
    });

    if (searchTrigger && searchContainer && searchInput) {
        searchTrigger.addEventListener('click', function(e) {
            // If the container is already open and there's text, submit the form
            if (searchContainer.classList.contains('is-open')) {
                if (searchInput.value.trim() !== '') {
                    searchContainer.submit();
                } else {
                    // If empty, close it
                    searchContainer.classList.remove('is-open');
                }
            } else {
                // Open it
                e.preventDefault();
                searchContainer.classList.add('is-open');
                searchInput.focus();
            }
        });

        // Close search if clicking outside
        document.addEventListener('click', function(e) {
            if (!searchContainer.contains(e.target)) {
                searchContainer.classList.remove('is-open');
            }
        });
    }
});
