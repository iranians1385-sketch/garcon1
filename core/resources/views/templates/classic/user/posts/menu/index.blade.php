@extends($activeTheme.'layouts.app')
@section('title', ___('Manage Menu').' - '.$post->title)
@section('header_buttons')
    @if(!empty($menu_languages))
        <div class="btn-group bootstrap-select user-lang-switcher"style="display:none;">
            <button type="button" class="btn dropdown-toggle btn-default" data-toggle="dropdown"
                    title="{{$default_menu_language->name}}">
                <span class="filter-option pull-left" id="user-lang">{{ strtoupper($default_menu_language->code)}}</span>&nbsp;
                <span class="caret"></span>
            </button>
            <div class="dropdown-menu scrollable-menu open">
                <ul class="dropdown-menu inner">
                    @foreach($menu_languages as $lang)
                        <li data-code="{{$lang->code}}">
                            <a role="menuitem" tabindex="-1" rel="alternate"
                               href="#">{{$lang->name}}</a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif
    <a href="javascript:void(0)" class="button ripple-effect button-sliding-icon margin-left-auto add-category">
        {{___('Add Category')}}<i class="icon-feather-plus"></i>
    </a>
@endsection
@section('content')
    <div class="js-accordion sortable-container"
         data-reorder-route="{{route('venues.reorderCategory', $post->id)}}">
        @foreach($post->menu_categories as $category)
            <!-- Dashboard Box -->
            <div class="dashboard-box margin-top-0 margin-bottom-15 js-accordion-item mt-5  " data-id="{{$category->id}}">

                <!-- Headline -->
                <div class="headline js-accordion-header ">
                    <h3><i class="icon-feather-menu quickad-js-handle"></i> <span
                            class="category-display-name">{{$category->name}}</span></h3>
                    <div class="margin-left-auto line-height-1">
                        <a href="#"
                           data-catid="{{$category->id}}"
                           class="button ripple-effect btn-sm add-sub-category"
                           title="{{ ___('Add Sub Category') }}"
                           data-tippy-placement="top">
                            <i class="icon-feather-folder-plus margin-left-0"></i>
                        </a>
                        <a href="#" data-catid="{{$category->id}}" class="button ripple-effect btn-sm add-menu-item"
                           title="{{ ___('Add Menu Item') }}" data-tippy-placement="top"><i
                                class="icon-feather-plus margin-left-0"></i></a>
                        <a href="#" data-catid="{{$category->id}}" class="button ripple-effect btn-sm edit-category"
                           title="{{ ___('Edit Category') }}" data-tippy-placement="top"><i
                                class="icon-feather-edit margin-left-0"></i></a>
                        <a href="{{ route('venues.deleteCategory', $post->id) }}" data-id="{{$category->id}}"
                           class="button red ripple-effect btn-sm delete-item"
                           title="{{ ___('Delete Category') }}" data-tippy-placement="top"><i
                                class="icon-feather-trash-2 margin-left-0"></i></a>
                    </div>
                </div>

                <div class="content with-padding padding-bottom-10 p-3 p-3 p-3js-accordion-body dark" style="display: none">
                    @if(count($category->subcategories))
                        <div class="js-accordion sortable-container"
                             data-reorder-route="{{route('venues.reorderCategory', $post->id)}}">
                            @foreach($category->subcategories as $subcategory)

                                <div class="dashboard-box margin-top-0 margin-bottom-15 js-accordion-item"
                                     data-id="{{$subcategory->id}}">

                                    <div class="headline js-accordion-header small">
                                        <h3><i class="icon-feather-menu quickad-js-handle"></i> <span
                                                class="category-display-name">{{$subcategory->name}}</span></h3>
                                        <div class="margin-left-auto line-height-1">
                                            <a href="#" data-catid="{{$subcategory->id}}"
                                               class="button ripple-effect btn-sm add-menu-item"
                                               title="{{ ___('Add Menu Item') }}" data-tippy-placement="top"><i
                                                    class="icon-feather-plus margin-left-0"></i></a>
                                            <a href="#"
                                               data-parent="{{$category->id}}"
                                               data-catid="{{$subcategory->id}}"
                                               class="button ripple-effect btn-sm edit-sub-category"
                                               title="{{ ___('Edit Sub Category') }}" data-tippy-placement="top"><i
                                                    class="icon-feather-edit margin-left-0"></i></a>
                                            <a href="{{ route('venues.deleteCategory', $post->id) }}"
                                               data-id="{{$subcategory->id}}"
                                               class="button red ripple-effect btn-sm delete-item"
                                               title="{{ ___('Delete Sub Category') }}"
                                               data-tippy-placement="top"><i
                                                    class="icon-feather-trash-2 margin-left-0"></i></a>
                                        </div>
                                    </div>
                                    <div class="content with-padding padding-bottom-10 p-3 p-3 p-3js-accordion-body"
                                         style="display: none">
                                        @include($activeTheme.'user.posts.menu.item', ['menus' => $subcategory->menus])
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @include($activeTheme.'user.posts.menu.item', ['menus' => $category->menus])
                </div>
            </div>
        @endforeach
    </div>



    <!-- Add Category Popup -->
    <div id="add-category-dialog" class="zoom-anim-dialog mfp-hide dialog-with-tabs">
        <!--Tabs -->
        <div class="sign-in-form">
            <ul class="popup-tabs-nav">
                <li><a>{{___('Add Category')}}</a></li>
            </ul>

            <div class="popup-tabs-container">
                <form id="add-category-form" method="post" action="{{route('venues.addCategory', $post->id)}}"
                      enctype="multipart/form-data">
                    @csrf
                    <div class="popup-tab-content">
                        <div class="submit-field">
                            <input name="name" type="text" class="with-border" placeholder="{{___('Name')}}" required>
                        </div>
                        <div class="submit-field">
                            <h5>{{___('Image')}}</h5>
                            <div class="input-file">
                                <img src="{{asset('storage/menu/default.png')}}" id="category-image" alt="">
                            </div>
                            <div class="uploadButton margin-top-30">
                                <input class="uploadButton-input" type="file" accept="image/*"
                                       onchange="readImageURL(this,'category-image')" id="image_upload"
                                       name="image"/>
                                <label class="uploadButton-button ripple-effect"
                                       for="image_upload">{{___('Upload Image')}}</label>
                            </div>
                        </div>
                        <!-- Button -->
                        <button class="button full-width button-sliding-icon ripple-effect" type="submit">
                            {{___('Add')}} <i class="icon-material-outline-arrow-right-alt"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- Add Category Popup / End -->

    <!-- Edit Category Popup -->
    <div id="edit-category-dialog" class="zoom-anim-dialog mfp-hide dialog-with-tabs">
        <!--Tabs -->
        <div class="sign-in-form">
            <ul class="popup-tabs-nav">
                <li><a>{{___('Edit Category')}}</a></li>
            </ul>

            <div class="popup-tabs-container">
                <form id="edit-category-form" method="post" action="{{route('venues.updateCategory', $post->id)}}"
                      enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="id" id="edit-category-id">
                    <div class="popup-tab-content">
                        <div class="submit-field">
                            <input name="name" type="text" class="with-border" placeholder="{{___('Name')}}" required>
                        </div>
                        <div class="submit-field">
                            <h5>{{___('Image')}}</h5>
                            <div class="input-file">
                                <img src="{{ isset($category) && $category->image ? asset('storage/menu/' . $category->image) : asset('storage/menu/default.png') }}" id="edit-category-image" alt="">
                            </div>
                            <div class="uploadButton margin-top-30">
                                <input class="uploadButton-input" type="file" accept="image/*"
                                       onchange="readImageURL(this,'edit-category-image')" id="edit-image_upload"
                                       name="image"/>
                                <label class="uploadButton-button ripple-effect"
                                       for="edit-image_upload">{{___('Upload Image')}}</label>
                            </div>
                        </div>
                        <!-- Button -->
                        <button class="button full-width button-sliding-icon ripple-effect" type="submit">
                            {{___('Update')}} <i class="icon-material-outline-arrow-right-alt"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- Edit Category Popup / End -->

    <!-- Add Sub Category Popup -->
    <div id="add-sub-category-dialog" class="zoom-anim-dialog mfp-hide dialog-with-tabs">
        <!--Tabs -->
        <div class="sign-in-form">
            <ul class="popup-tabs-nav">
                <li><a>{{___('Add Sub Category')}}</a></li>
            </ul>

            <div class="popup-tabs-container">
                <!-- Tab -->
                <div class="popup-tab-content">
                    <form action="{{route('venues.addSubCategory', $post->id)}}" method="post"
                          id="add-sub-category-form">
                        @csrf
                        <div class="submit-field">
                            <input type="text" class="with-border" name="name" placeholder="{{ ___('Name') }}" required>
                            <input type="hidden" class="with-border" name="parent">
                        </div>
                        <!-- Button -->
                        <button class="margin-top-0 button button-sliding-icon ripple-effect"
                                type="submit">{{___('Save')}} <i class="icon-material-outline-arrow-right-alt"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <!-- Add Sub Category Popup / End -->

    <!-- Edit Sub Category Popup -->
    <div id="edit-sub-category-dialog" class="zoom-anim-dialog mfp-hide dialog-with-tabs">
        <!--Tabs -->
        <div class="sign-in-form">
            <ul class="popup-tabs-nav">
                <li><a>{{___('Edit Sub Category')}}</a></li>
            </ul>

            <div class="popup-tabs-container">
                <!-- Tab -->
                <div class="popup-tab-content">
                    <form action="{{route('venues.updateSubCategory', $post->id)}}" method="post"
                          id="edit-sub-category-form">
                        @csrf
                        <div class="submit-field margin-bottom-5">
                            <input type="text" class="with-border" name="name" placeholder="{{ ___('Name') }}" required>
                            <input type="hidden" class="with-border" name="id">
                        </div>
                        <div class="margin-bottom-5">
                            <a href="javascript:void(0)"
                               class="show-hide-submit-field"><small><span
                                        class="plus-minus">+</span> {{___('Edit Category')}}</small></a>
                            <div class="submit-field margin-top-10" style="display: none">
                                <select class="with-border selectpicker" name="parent" data-container="body">
                                    @foreach($post->menu_categories as $category)
                                        <option value="{{$category->id}}">{{$category->name}}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <!-- Button -->
                        <button class="margin-top-0 button button-sliding-icon ripple-effect"
                                type="submit">{{___('Save')}} <i class="icon-material-outline-arrow-right-alt"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <!-- Edit Sub Category Popup / End -->

    <!-- Add Menu Item Popup -->
    <div id="add-menu-item-dialog" class="zoom-anim-dialog mfp-hide dialog-with-tabs">
        <!--Tabs -->
        <div class="sign-in-form">
            <ul class="popup-tabs-nav">
                <li><a>{{___('Add Menu Item')}}</a></li>
            </ul>
            <div class="popup-tabs-container">
                <form id="add-menu-item-form" method="post" action="{{route('venues.addMenuItem', $post->id)}}"
                      enctype="multipart/form-data">
                    @csrf
                    <div class="popup-tab-content">
                        <div class="submit-field">
                            <input name="name" type="text" class="with-border" placeholder="{{___('Name')}}" required>
                        </div>
                        <div class="submit-field">
                            <textarea name="description" rows="2" class="with-border"
                                      placeholder="{{___('Description')}}"></textarea>
                        </div>
                        <div class="submit-field">
                            <input name="price" type="number" step="0.01" class="with-border" placeholder="{{___('Price')}}"
                                   required>
                        </div>
                        <div class="submit-field">
                            <select name="type" class="selectpicker with-border" id="menu-item-type">
                                <option value="veg">{{___('Veg')}}</option>
                                <option value="nonveg">{{___('Non Veg')}}</option>
                            </select>
                        </div>
                        @if(config('settings.admin_allergies'))
                            <div class="submit-field">
                                <h5>{{___('Allergies')}}</h5>
                                <select name="allergies[]" class="selectpicker with-border" multiple
                                        title="{{___(' Select allergies')}}" data-container="body">
                                    @foreach($allergies as $allergy)
                                        <option value="{{$allergy->id}}">
                                            {{!empty($allergy->translations->{get_lang()}->title) ? $allergy->translations->{get_lang()}->title : $allergy->title}}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        <div class="submit-field">
                            <h5>{{___('Image')}}</h5>
                            <div class="input-file">
                                <img src="{{asset('storage/menu/default.png')}}" id="menu-item-image" alt="">
                            </div>
                            <div class="uploadButton margin-top-30">
                                <input class="uploadButton-input" type="file" accept="image/*"
                                       onchange="readImageURL(this,'menu-item-image')" id="image_upload"
                                       name="image"/>
                                <label class="uploadButton-button ripple-effect"
                                       for="image_upload">{{___('Upload Image')}}</label>
                            </div>
                        </div>
                        <div class="submit-field">
                            <label class="switch padding-left-40">
                                <input name="active" value="1" type="checkbox" checked>
                                <span class="switch-button"></span> {{___('Available')}}
                            </label>
                        </div>
                        <div class="submit-field">
                            <label class="switch padding-left-40">
                                <input name="suggested" value="1" type="checkbox" checked id="add-suggested-checkbox" onchange="document.getElementById('add-suggestion-title-field').style.display = this.checked ? 'block' : 'none';">
                                <span class="switch-button"></span> {{___('Suggested Item')}}
                            </label>
                        </div>
                        <div class="submit-field" id="add-suggestion-title-field">
                            <input name="suggestion_title" type="text" class="with-border" placeholder="{{___('Suggestion Title (e.g. Today\'s Special')}}" id="add-suggestion-title-input">
                        </div>
                        <input name="category_id" type="hidden"/>
                        <div class="submit-field margin-bottom-5">
                            <a href="javascript:void(0)"
                               class="show-hide-submit-field"><small><span
                                        class="plus-minus">+</span> {{___('Edit Category')}}</small></a>
                            <div class="submit-field margin-top-10" style="display: none">
                                <select class="with-border selectpicker" name="category_id" data-container="body">
                                    @foreach($post->menu_categories as $category)
                                        <option value="{{$category->id}}">{{$category->name}}</option>
                                        @foreach($category->subcategories as $subcategory)
                                            <option value="{{$subcategory->id}}"> -- {{$subcategory->name}}</option>
                                        @endforeach
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <input name="id" type="hidden"/>
                        <!-- Button -->
                        <button class="margin-top-0 button button-sliding-icon ripple-effect"
                                type="submit">{{___('Save')}} <i class="icon-material-outline-arrow-right-alt"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- Add Menu Item Popup / End -->

    <!-- Edit Menu Item Popup -->
    <div id="edit-menu-item-dialog" class="zoom-anim-dialog mfp-hide dialog-with-tabs">
        <!--Tabs -->
        <div class="sign-in-form">
            <ul class="popup-tabs-nav">
                <li><a>{{___('Edit Menu Item')}}</a></li>
            </ul>
            <div class="popup-tabs-container">
                <form id="edit-menu-item-form" method="post" action="{{route('venues.updateMenuItem', $post->id)}}"
                      enctype="multipart/form-data">
                    @csrf
                    <div class="popup-tab-content">
                        <div class="submit-field">
                            <input name="name" type="text" class="with-border" placeholder="{{___('Name')}}" required>
                        </div>
                        <div class="submit-field">
                            <textarea name="description" rows="2" class="with-border"
                                      placeholder="{{___('Description')}}"></textarea>
                        </div>
                        <div class="submit-field">
                            <input name="price" type="number" step="0.01" class="with-border" placeholder="{{___('Price')}}"
                                   required>
                        </div>
                        <div class="submit-field">
                            <select name="type" class="selectpicker with-border" id="menu-item-type">
                                <option value="veg">{{___('Veg')}}</option>
                                <option value="nonveg">{{___('Non Veg')}}</option>
                            </select>
                        </div>
                        @if(config('settings.admin_allergies'))
                            <div class="submit-field">
                                <h5>{{___('Allergies')}}</h5>
                                <select name="allergies[]" class="selectpicker with-border" multiple
                                        title="{{___(' Select allergies')}}" data-container="body">
                                    @foreach($allergies as $allergy)
                                        <option value="{{$allergy->id}}">
                                            {{!empty($allergy->translations->{get_lang()}->title) ? $allergy->translations->{get_lang()}->title : $allergy->title}}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        <div class="submit-field">
                            <h5>{{___('Image')}}</h5>
                            <div class="input-file">
                                <img src="{{asset('storage/menu/default.png')}}" id="menu-item-image1" alt="">
                            </div>
                            <div class="uploadButton margin-top-30">
                                <input class="uploadButton-input" type="file" accept="image/*"
                                       onchange="readImageURL(this,'menu-item-image1')" id="image_upload"
                                       name="image"/>
                                <label class="uploadButton-button ripple-effect"
                                       for="image_upload">{{___('Upload Image')}}</label>
                            </div>
                        </div>
                        <div class="submit-field margin-bottom-5">
                            <label class="switch padding-left-40">
                                <input name="active" value="1" type="checkbox" checked>
                                <span class="switch-button"></span> {{___('Available')}}
                            </label>
                        </div>
                        <div class="submit-field margin-bottom-5">
                            <label class="switch padding-left-40">
                                <input name="suggested" value="1" type="checkbox" id="suggested-menu-checkbox">
                                <span class="switch-button"></span> {{___('Suggested Item')}}
                            </label>
                        </div>
                        <div class="submit-field margin-bottom-5" id="suggestion-title-field" style="display: none;">
                            <input name="suggestion_title" type="text" class="with-border" placeholder="{{___('Suggestion Title (e.g. Today\'s Special')}}" id="suggestion-title-input">
                        </div>
                        <div class="margin-bottom-5">
                            <a href="javascript:void(0)"
                               class="show-hide-submit-field"><small><span
                                        class="plus-minus">+</span> {{___('Edit Category')}}</small></a>
                            <div class="submit-field margin-top-10" style="display: none">
                                <select class="with-border selectpicker" name="category_id" data-container="body">
                                    @foreach($post->menu_categories as $category)
                                        <option value="{{$category->id}}">{{$category->name}}</option>
                                        @foreach($category->subcategories as $subcategory)
                                            <option value="{{$subcategory->id}}"> -- {{$subcategory->name}}</option>
                                        @endforeach
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <input name="id" type="hidden"/>
                        <!-- Button -->
                        <button class="margin-top-0 button button-sliding-icon ripple-effect"
                                type="submit">{{___('Save')}} <i class="icon-material-outline-arrow-right-alt"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- Edit Menu Item Popup / End -->

@endsection

@push('scripts_vendor')
    <script>
        // Debug function to track the suggested checkbox
        function debugEditMenuForm(data) {
            console.log('Menu data:', data);
            console.log('Suggested value:', data.suggested);
            console.log('Suggested checkbox state:', $('#edit-menu-item-form').find('[name="suggested"]').prop('checked'));
        }

        // Direct solution for showing/hiding suggestion title field
        document.addEventListener('DOMContentLoaded', function() {
            // Fix for the edit menu item dialog
            $('.edit-menu-item').on('click', function() {
                var data = $(this).data('data');
                // Parse data if needed
                if (typeof data === 'string') {
                    try {
                        data = JSON.parse(data);
                    } catch(e) {
                        console.error('Error parsing menu data:', e);
                        return;
                    }
                }

                // Force set field visibility after dialog is opened
                setTimeout(function() {
                    // 1. Make sure checkbox is set correctly
                    var suggestedCheckbox = document.getElementById('suggested-menu-checkbox');
                    if (suggestedCheckbox) {
                        suggestedCheckbox.checked = data.suggested == '1';

                        // 2. Force display the title field if checkbox is checked
                        var titleField = document.getElementById('suggestion-title-field');
                        if (titleField) {
                            titleField.style.display = suggestedCheckbox.checked ? 'block' : 'none';
                            console.log("Set title field display to:", titleField.style.display);
                        }

                        // 3. Update title field value if exists
                        var titleInput = document.getElementById('suggestion-title-input');
                        if (titleInput && data.suggestion_title) {
                            titleInput.value = data.suggestion_title;
                        }

                        // 4. Add a direct event listener to checkbox
                        suggestedCheckbox.addEventListener('change', function() {
                            if (titleField) {
                                titleField.style.display = this.checked ? 'block' : 'none';
                                console.log("Changed title field display to:", titleField.style.display);
                            }
                        });
                    }
                }, 500); // Increased timeout to ensure dialog is fully rendered
            });
        });

        const LANG_ARE_YOU_SURE = @json(___('All data within this section will be deleted. Are you sure?')),
            DEFAULT_IMAGE_URL = @json(asset('storage/menu/default.png'));

        $('.user-lang-switcher').on('click', '.dropdown-menu li', function (e) {
            e.preventDefault();
            var code = $(this).data('code');
            if (code != null) {
                $('#user-lang').html(code.toUpperCase());
                $.cookie('Quick_user_lang_code', code, {path: '/'});
                location.reload();
            }
        });

        function readImageURL(input, imageId) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                reader.onload = function (e) {
                    $('#' + imageId).attr('src', e.target.result);
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        function editCategory(id, name, image) {
            $('#edit-category-id').val(id);
            $('#edit-category-form input[name="name"]').val(name);
            $('#edit-category-image').attr('src', image);
            $.magnificPopup.open({
                items: {
                    src: '#edit-category-dialog',
                    type: 'inline'
                },
                closeBtnInside: true,
                fixedContentPos: false
            });
        }

    </script>
    <script src="{{ asset('assets/global/js/jquery-ui.min.js') }}"></script>
    <script
        src="{{ asset('assets/global/js/jquery.ui.touch-punch.min.js') }}"></script>
    <script src="{{ asset($activeThemeAssets.'js/menu.js?var='.config('appinfo.version')) }}"></script>

    <script>
    // This script will run when the edit menu item dialog is about to be opened
    document.addEventListener('DOMContentLoaded', function() {
        // Add a direct click handler to all edit menu item buttons
        document.querySelectorAll('.edit-menu-item').forEach(function(button) {
            button.addEventListener('click', function() {
                // Get the data attribute
                var menuData = this.getAttribute('data-data');

                // Parse the JSON if it's a string
                if (typeof menuData === 'string') {
                    try {
                        menuData = JSON.parse(menuData);
                    } catch(e) {
                        console.error('Failed to parse menu data:', e);
                        return;
                    }
                }

                // Wait for the popup to be fully opened
                setTimeout(function() {
                    // Get the suggested checkbox
                    var suggestedCheckbox = document.getElementById('suggested-menu-checkbox');
                    if (suggestedCheckbox) {
                        // Set the checked state based on the data
                        suggestedCheckbox.checked = menuData.suggested == '1';
                        console.log('Set suggested checkbox directly:', menuData.suggested, suggestedCheckbox.checked);
                    }
                }, 300);
            });
        });
    });
    </script>
@endpush
