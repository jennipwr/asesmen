const searchForm = document.getElementById('menu-search');

if (searchForm) {
    const searchInput = searchForm.querySelector('input');

    const menuOptions = Array.from(
        document.querySelectorAll('#menu-list option')
    );

    searchForm.addEventListener('submit', function (event) {
        event.preventDefault();

        const query = searchInput.value
            .trim()
            .toLowerCase();

        if (!query) {
            return;
        }

        // Cari menu dengan nama yang sama.
        let selectedMenu = menuOptions.find(function (option) {
            return option.value.toLowerCase() === query;
        });

        // Jika tidak ditemukan, cari berdasarkan sebagian nama.
        if (!selectedMenu) {
            selectedMenu = menuOptions.find(function (option) {
                return option.value.toLowerCase().includes(query);
            });
        }

        if (selectedMenu) {
            window.location.href = selectedMenu.dataset.url;
        } else {
            searchInput.setCustomValidity('Menu tidak ditemukan.');
            searchInput.reportValidity();
        }
    });

    searchInput.addEventListener('input', function () {
        searchInput.setCustomValidity('');
    });
}