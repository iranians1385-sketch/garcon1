<div class="tab-pane" id="quick_logo_favicon">
    <form method="post" id="logo_settings_form" class="ajax_submit_form" data-action="{{ route('admin.settings.update') }}"
          data-ajax-sidepanel="true" enctype="multipart/form-data">

        <div class="quick-card card">
            <div class="card-header">
                <h5>{{ ___('Logo & Favicon') }}</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-lg-6">
                        <div class="mb-3">
                            <label class="form-label">{{ ___('Favicon Icon') }}</label>
                            <div class="mb-3">
                                <div class="quick-imgview bg-light">
                                    <img id="favicon_img"
                                         src="{{ asset('storage/logo/'.$settings->site_favicon) }}"
                                         onerror="this.onerror=null;this.src='{{ asset('assets/templates/classic/images/logo-empty.svg') }}';">
                                </div>
                            </div>
                            <label for="site_favicon" class="btn btn-primary w-100 mb-2" tabindex="0">
                                <i class="fas fa-upload me-2"></i>
                                {{ ___('Upload New Image') }}
                                <input name="site_favicon" type="file" id="site_favicon" hidden
                                       onchange="readURL(this,'favicon_img')"
                                       accept=".jpg, .jpeg, .png">
                            </label>
                            <small class="text-muted">{{ ___('Allowed JPG, JPEG or PNG. Prefer a square image; it will be cropped to 512×512 for Google Search.') }}</small>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="mb-3">
                            <label class="form-label">{{ ___('Admin Logo') }}</label>
                            <div class="mb-3">
                                <div class="quick-imgview bg-light">
                                    <img id="admin_logo_img"
                                         src="{{ asset('storage/logo/'.$settings->site_admin_logo) }}"
                                         onerror="this.onerror=null;this.src='{{ asset('assets/templates/classic/images/logo-empty.svg') }}';">
                                </div>
                            </div>
                            <label for="site_admin_logo" class="btn btn-primary w-100 mb-2" tabindex="0">
                                <i class="fas fa-upload me-2"></i>
                                {{ ___('Upload New Image') }}
                                <input name="site_admin_logo" type="file" id="site_admin_logo" hidden
                                       onchange="readURL(this,'admin_logo_img')"
                                       accept=".jpg, .jpeg, .png">
                            </label>
                            <small class="text-muted">{{ ___('Allowed JPG, JPEG or PNG.') }}</small>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="mb-3">
                            <label class="form-label">{{ ___('Site Logo (Dark)') }}</label>
                            <div class="mb-3">
                                <div class="quick-imgview bg-light">
                                    <img id="site_logo_img"
                                         src="{{ asset('storage/logo/'.$settings->site_logo) }}"
                                         onerror="this.onerror=null;this.src='{{ asset('assets/templates/classic/images/logo-empty.svg') }}';">
                                </div>
                            </div>
                            <label for="site_logo" class="btn btn-primary w-100 mb-2" tabindex="0">
                                <i class="fas fa-upload me-2"></i>
                                {{ ___('Upload New Image') }}
                                <input name="site_logo" type="file" id="site_logo" hidden
                                       onchange="readURL(this,'site_logo_img')"
                                       accept=".jpg, .jpeg, .png">
                            </label>
                            <small class="text-muted">{{ ___('Allowed JPG, JPEG or PNG.') }}</small>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="mb-3">
                            <label class="form-label">{{ ___('Footer Logo (Light)') }}</label>
                            <div class="mb-3">
                                <div class="quick-imgview bg-dark">
                                    <img id="footer_logo_img"
                                         src="{{ asset('storage/logo/'.$settings->site_logo_footer) }}"
                                         onerror="this.onerror=null;this.src='{{ asset('assets/templates/classic/images/logo-empty.svg') }}';">
                                </div>
                            </div>
                            <label for="site_logo_footer" class="btn btn-primary w-100 mb-2" tabindex="0">
                                <i class="fas fa-upload me-2"></i>
                                {{ ___('Upload New Image') }}
                                <input name="site_logo_footer" type="file" id="site_logo_footer" hidden
                                       onchange="readURL(this,'footer_logo_img')"
                                       accept=".jpg, .jpeg, .png">
                            </label>
                            <small class="text-muted">{{ ___('Allowed JPG, JPEG or PNG.') }}</small>
                        </div>
                    </div>


                    <div class="col-lg-6">
                        <div class="mb-3">
                            <label class="form-label">{{ ___('Social Share Image') }}</label>
                            <div class="mb-3">
                                <div class="quick-img-card bg-light">
                                    <img id="social_image_img"
                                         src="{{ asset('storage/logo/'.@$settings->social_share_image) }}"
                                         onerror="this.onerror=null;this.src='{{ asset('assets/templates/classic/images/logo-empty.svg') }}';"
                                         width="100%">
                                </div>
                            </div>
                            <label for="social_share_image" class="btn btn-primary w-100 mb-2" tabindex="0">
                                <i class="fas fa-upload me-2"></i>
                                {{ ___('Upload New Image') }}
                                <input name="social_share_image" type="file" id="social_share_image" hidden
                                       onchange="readURL(this,'social_image_img')"
                                       accept="image/jpg, image/jpeg">
                            </label>
                            <small class="text-muted">
                                {{ ___('Allowed JPG or JPEG.') }} <strong>600x315px.</strong>
                            </small>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-footer">
                <input type="hidden" name="logo_setting" value="1">
                <button name="submit" type="submit" class="btn btn-primary">{{ ___('Save Changes') }}</button>
            </div>
        </div>
    </form>
</div>

@push('scripts_at_bottom')
    <script>
        var logoFormSubmitting = false;

        $('#logo_settings_form').on('submit', function () {
            logoFormSubmitting = true;
        });

        $(document).on('ajaxComplete', function (event, xhr, settings) {
            if (!logoFormSubmitting || !settings.url || settings.url.indexOf('{{ route('admin.settings.update') }}') === -1) {
                return;
            }

            logoFormSubmitting = false;

            try {
                var response = xhr.responseJSON;
                if (response && response.success) {
                    setTimeout(function () {
                        window.location.hash = 'quick_logo_favicon';
                        window.location.reload();
                    }, 800);
                }
            } catch (e) {}
        });
    </script>
@endpush
