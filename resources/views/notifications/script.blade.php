<script>
    document.addEventListener('DOMContentLoaded', function () {

        // ==========================================
        // CONFIGURATION
        // ==========================================

        const POLLING_INTERVAL = 30000;
        const REQUEST_TIMEOUT = 15000;

        const dropdown = document.getElementById(
            'notificationDropdown'
        );

        const badge = document.getElementById(
            'notificationUnreadBadge'
        );

        const content = document.getElementById(
            'notificationDropdownContent'
        );

        const statusMessage = document.getElementById(
            'notificationStatusMessage'
        );

        if (!dropdown || !badge || !content) {
            return;
        }

        const latestUrl = dropdown.dataset.latestUrl;

        if (!latestUrl) {
            return;
        }

        let pollingTimer = null;
        let pendingRefresh = null;
        let isMarkingAsRead = false;
        let isStopped = false;


        // ==========================================
        // UPDATE UNREAD BADGE
        // ==========================================

        function updateUnreadBadge(count) {

            count = Number(count);

            badge.textContent = count > 99
                ? '99+'
                : count;

            badge.classList.toggle(
                'hidden',
                count === 0
            );
        }


        // ==========================================
        // STATUS MESSAGE
        // ==========================================

        function showStatus(message = '') {

            if (!statusMessage) {
                return;
            }

            statusMessage.textContent = message;

            statusMessage.classList.toggle(
                'hidden',
                message === ''
            );
        }


        // ==========================================
        // STOP POLLING
        // ==========================================

        function stopPolling() {

            if (pollingTimer !== null) {

                clearInterval(pollingTimer);

                pollingTimer = null;
            }
        }


        // ==========================================
        // JSON REQUEST
        // ==========================================

        async function requestJson(url, options = {}) {

            const controller = new AbortController();

            const timeout = setTimeout(() => {
                controller.abort();
            }, REQUEST_TIMEOUT);

            try {

                const response = await fetch(url, {
                    ...options,

                    credentials: 'same-origin',

                    cache: 'no-store',

                    signal: controller.signal,

                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        ...options.headers,
                    },
                });

                // Session expired atau redirect login
                if (
                    response.status === 401 ||
                    response.status === 419 ||
                    response.redirected
                ) {

                    isStopped = true;

                    stopPolling();

                    throw new Error(
                        'Session expired or redirected. Please reload the page.'
                    );
                }

                // Access forbidden
                if (response.status === 403) {

                    isStopped = true;

                    stopPolling();

                    throw new Error(
                        'You do not have access to notifications.'
                    );
                }

                if (!response.ok) {

                    throw new Error(
                        `Notification request failed (${response.status}).`
                    );
                }

                return await response.json();

            } finally {

                clearTimeout(timeout);
            }
        }


        // ==========================================
        // FETCH LATEST NOTIFICATIONS
        // ==========================================

        async function fetchLatestNotifications() {

            const data = await requestJson(latestUrl);

            const count = Number(data.unread_count);

            if (
                !Number.isInteger(count) ||
                count < 0 ||
                typeof data.html !== 'string'
            ) {
                throw new Error(
                    'Invalid notification response.'
                );
            }

            // Simpan posisi scroll
            const oldList = content.querySelector(
                '#notificationList'
            );

            const scrollTop = oldList
                ? oldList.scrollTop
                : 0;

            // Update Badge
            updateUnreadBadge(count);

            // Update Header & Notification List
            content.innerHTML = data.html;

            // Kembalikan posisi scroll
            const newList = content.querySelector(
                '#notificationList'
            );

            if (newList) {
                newList.scrollTop = scrollTop;
            }

            showStatus();
        }


        // ==========================================
        // HANDLE REQUEST ERROR
        // ==========================================

        function handleError(error) {

            console.warn(
                'Notification error:',
                error.message
            );

            const message = error.name === 'AbortError'
                ? 'Notification request timed out.'
                : error.message;

            showStatus(message);
        }


        // ==========================================
        // REFRESH NOTIFICATIONS
        // ==========================================

        function refreshNotifications() {

            if (
                isStopped ||
                isMarkingAsRead ||
                document.hidden ||
                pendingRefresh
            ) {
                return;
            }

            pendingRefresh = fetchLatestNotifications()
                .catch(handleError)
                .finally(() => {
                    pendingRefresh = null;
                });
        }


        // ==========================================
        // START POLLING
        // ==========================================

        function startPolling() {

            if (
                isStopped ||
                document.hidden ||
                pollingTimer !== null
            ) {
                return;
            }

            pollingTimer = setInterval(
                refreshNotifications,
                POLLING_INTERVAL
            );
        }


        // ==========================================
        // AJAX MARK ALL AS READ
        // ==========================================

        dropdown.addEventListener('submit', async function (event) {

            const form = event.target.closest(
                'form[data-notification-read-all]'
            );

            // Jangan ganggu form open notification
            if (!form) {
                return;
            }

            event.preventDefault();

            if (isMarkingAsRead || isStopped) {
                return;
            }

            isMarkingAsRead = true;

            const formData = new FormData(form);

            const actionUrl = form.action;

            const submitButton = form.querySelector(
                'button[type="submit"]'
            );

            if (submitButton) {

                submitButton.disabled = true;

                submitButton.textContent = 'Processing...';
            }

            try {

                // Tunggu refresh sebelumnya selesai
                // agar tidak terjadi request yang bertabrakan
                if (pendingRefresh) {
                    await pendingRefresh;
                }

                if (isStopped) {
                    return;
                }

                const data = await requestJson(actionUrl, {

                    method: 'POST',

                    body: formData,
                });

                if (!data.success) {

                    throw new Error(
                        data.message ||
                        'Failed to mark notifications as read.'
                    );
                }

                // Ambil status terbaru dari database
                await fetchLatestNotifications();

            } catch (error) {

                handleError(error);

            } finally {

                isMarkingAsRead = false;

                // Jika request gagal, aktifkan kembali tombol
                if (
                    submitButton &&
                    submitButton.isConnected
                ) {

                    submitButton.disabled = false;

                    submitButton.textContent =
                        'Mark all as read';
                }
            }
        });


        // ==========================================
        // REFRESH WHEN BELL IS CLICKED
        // ==========================================

        const bellButton = document.getElementById(
            'notificationDropdownButton'
        );

        if (bellButton) {

            bellButton.addEventListener('click', function () {

                refreshNotifications();

            });
        }


        // ==========================================
        // PAGE VISIBILITY
        // ==========================================

        document.addEventListener(
            'visibilitychange',
            function () {

                if (document.hidden) {

                    stopPolling();

                } else {

                    refreshNotifications();

                    startPolling();
                }
            }
        );


        // ==========================================
        // INITIAL POLLING
        // ==========================================

        startPolling();

    });
</script>