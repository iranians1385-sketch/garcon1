/**
 * CSRF Token Handler
 * Automatically handles 419 (Page Expired) errors by refreshing CSRF token,
 * or smart-reloading with a user-facing notice when recovery fails.
 */

(function($) {
    'use strict';

    var csrfRefreshInProgress = false;
    var failedRequests = [];
    var recoveryNotified = false;

    function recovery() {
        return window.CallbellSessionRecovery || null;
    }

    /**
     * Resolve CSRF refresh endpoint (supports subdirectory + locale prefix installs)
     */
    function getCsrfRefreshUrl() {
        var api = recovery();
        if (api && typeof api.getCsrfRefreshUrl === 'function') {
            return api.getCsrfRefreshUrl();
        }
        var metaUrl = $('meta[name="csrf-refresh-url"]').attr('content');
        if (metaUrl) {
            return metaUrl;
        }
        return '/csrf-token/refresh';
    }

    /**
     * Refresh CSRF token from server
     * @param {boolean} reloadOnFail - reload page when refresh fails (only for active 419 recovery)
     */
    function refreshCsrfToken(reloadOnFail) {
        return $.ajax({
            url: getCsrfRefreshUrl(),
            type: 'GET',
            dataType: 'json',
            cache: false
        }).done(function(response) {
            if (response.success && response.csrf_token) {
                $('meta[name="csrf-token"]').attr('content', response.csrf_token);
                $('input[name="_token"]').val(response.csrf_token);
                return response.csrf_token;
            }
        }).fail(function() {
            if (reloadOnFail) {
                var api = recovery();
                if (api) {
                    api.reloadWithNotice('csrf_expired_reload');
                } else if (window.location.pathname.indexOf('/login') === -1) {
                    window.location.reload();
                }
            }
        });
    }

    /**
     * Retry failed requests after CSRF token refresh
     */
    function retryFailedRequests() {
        var requests = failedRequests.slice();
        failedRequests = [];

        requests.forEach(function(requestConfig) {
            if (requestConfig.headers && requestConfig.headers['X-CSRF-TOKEN']) {
                requestConfig.headers['X-CSRF-TOKEN'] = $('meta[name="csrf-token"]').attr('content');
            }

            if (requestConfig.data) {
                if (requestConfig.data instanceof FormData) {
                    requestConfig.data.set('_token', $('meta[name="csrf-token"]').attr('content'));
                } else if (typeof requestConfig.data === 'object') {
                    requestConfig.data._token = $('meta[name="csrf-token"]').attr('content');
                }
            }

            $.ajax(requestConfig);
        });
    }

    function notifySilentRenewal() {
        if (recoveryNotified) {
            return;
        }
        recoveryNotified = true;
        var api = recovery();
        if (api) {
            api.notifyRenewed();
        }
        setTimeout(function() {
            recoveryNotified = false;
        }, 4000);
    }

    /**
     * Handle 419 error
     */
    function handle419Error(xhr, requestConfig) {
        if (csrfRefreshInProgress) {
            failedRequests.push(requestConfig);
            return;
        }

        csrfRefreshInProgress = true;

        refreshCsrfToken(true).done(function() {
            csrfRefreshInProgress = false;

            if (requestConfig) {
                if (requestConfig.headers) {
                    requestConfig.headers['X-CSRF-TOKEN'] = $('meta[name="csrf-token"]').attr('content');
                }
                if (requestConfig.data) {
                    if (requestConfig.data instanceof FormData) {
                        requestConfig.data.set('_token', $('meta[name="csrf-token"]').attr('content'));
                    } else if (typeof requestConfig.data === 'object') {
                        requestConfig.data._token = $('meta[name="csrf-token"]').attr('content');
                    }
                }

                $.ajax(requestConfig).done(function() {
                    notifySilentRenewal();
                }).fail(function(retryXhr) {
                    if (retryXhr && retryXhr.status === 419) {
                        var api = recovery();
                        if (api) {
                            api.reloadWithNotice('session_expired_reload');
                            return;
                        }
                    }
                    if (requestConfig.error) {
                        requestConfig.error(retryXhr, retryXhr.statusText, 'error');
                    }
                });
            } else {
                notifySilentRenewal();
            }

            retryFailedRequests();
        }).fail(function() {
            csrfRefreshInProgress = false;
        });
    }

    /**
     * Setup global AJAX error handler
     */
    $(document).ajaxError(function(event, xhr, settings) {
        if (xhr.status === 419) {
            event.preventDefault();

            var requestConfig = $.extend(true, {}, settings, {
                error: settings.error,
                success: settings.success,
                complete: settings.complete
            });

            handle419Error(xhr, requestConfig);
            return false;
        }
    });

    /**
     * Setup global AJAX defaults to include CSRF token
     */
    $.ajaxSetup({
        beforeSend: function(xhr, settings) {
            if (!/^(GET|HEAD|OPTIONS|TRACE)$/i.test(settings.type) && !this.crossDomain) {
                var token = $('meta[name="csrf-token"]').attr('content');
                if (token) {
                    xhr.setRequestHeader('X-CSRF-TOKEN', token);
                }
            }
        }
    });

    /**
     * Periodically refresh CSRF token to prevent expiration
     * This runs every 30 minutes (1800000 ms)
     */
    setInterval(function() {
        refreshCsrfToken(false);
    }, 1800000);

    /**
     * Refresh CSRF token on page visibility change (when user returns to tab)
     */
    document.addEventListener('visibilitychange', function() {
        if (!document.hidden) {
            refreshCsrfToken(false);
        }
    });

    /**
     * Refresh CSRF token when page becomes active (mobile devices)
     */
    window.addEventListener('focus', function() {
        refreshCsrfToken(false);
    });

})(jQuery);
