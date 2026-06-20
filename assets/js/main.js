document.addEventListener('DOMContentLoaded', function() {
    const searchTrigger = document.getElementById('search-trigger');
    const searchContainer = document.getElementById('header-search-form');
    const searchInput = document.getElementById('search-input');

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