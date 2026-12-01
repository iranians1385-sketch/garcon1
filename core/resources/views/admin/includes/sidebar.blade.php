<aside id="layout-menu" class="layout-menu menu-vertical menu bg-menu-theme admin-sidebar">
    <div class="app-brand demo admin-sidebar-brand">
        <a href="{{ route('admin.dashboard') }}" class="app-brand-link">
            <span class="app-brand-logo demo">
                <img width="35" class="me-1" src="{{ asset('storage/logo/'.$settings->site_admin_logo) }}" alt="{{ @$settings->site_title }}" />
            </span>
            <span class="app-brand-text demo menu-text fw-bold">{{ @$settings->site_title ?: 'گارچن' }} <small>مدیریت</small></span>
        </a>
        <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto d-xl-none" aria-label="بستن منو">
            <i class="icon-feather-chevron-right fs-5 align-middle"></i>
        </a>
    </div>

    <div class="menu-inner-shadow"></div>
    <ul class="menu-inner py-1">
        <li class="menu-header small text-uppercase">
            <span class="menu-header-text">مرکز مدیریت</span>
        </li>
        <li class="menu-item" data-page="dashboard">
            <a href="{{ route('admin.dashboard') }}" class="menu-link">
                <i class="menu-icon icon-feather-grid"></i>
                <div class="text-truncate">نمای کلی</div>
            </a>
        </li>
        <li class="menu-item" data-page="notifications">
            <a href="{{ route('admin.notifications.index') }}" class="menu-link">
                <i class="menu-icon icon-feather-bell"></i>
                <div class="text-truncate">اعلان‌ها</div>
                @if (!empty($totalUnreadNotifications))
                    <span class="badge rounded-pill bg-danger ms-auto">{{ $totalUnreadNotifications }}</span>
                @endif
            </a>
        </li>
        <li class="menu-item" data-page="demo-requests">
            <a href="{{ route('admin.demo-requests.index') }}" class="menu-link">
                <i class="menu-icon icon-feather-message-square"></i>
                <div class="text-truncate">درخواست‌های ارتباط</div>
                @if (!empty($totalNewContactRequests))
                    <span class="badge rounded-pill bg-warning text-dark ms-auto">{{ $totalNewContactRequests }}</span>
                @endif
            </a>
        </li>
        <li class="menu-item" data-page="customer-success">
            <a href="{{ route('admin.customer-success.index') }}" class="menu-link">
                <i class="menu-icon icon-feather-trending-up"></i>
                <div class="text-truncate">موفقیت مشتری</div>
            </a>
        </li>

        <li class="menu-header small text-uppercase">
            <span class="menu-header-text">کسب‌وکارها و کاربران</span>
        </li>
        <li class="menu-item" data-page="posts">
            <a href="{{ route('admin.posts.index') }}" class="menu-link">
                <i class="menu-icon far fa-utensils"></i>
                <div class="text-truncate">{{ ___('Restaurants') }}</div>
            </a>
        </li>
        <li class="menu-item" data-page="users">
            <a href="{{ route('admin.users.index') }}" class="menu-link">
                <i class="menu-icon icon-feather-users"></i>
                <div class="text-truncate">{{ ___('Manage Users') }}</div>
            </a>
        </li>
        <li class="menu-item" data-page="allergies">
            <a href="{{ route('admin.allergies.index') }}" class="menu-link">
                <i class="menu-icon icon-feather-alert-circle"></i>
                <div class="text-truncate">{{ ___('Allergies') }}</div>
            </a>
        </li>

        <li class="menu-header small text-uppercase">
            <span class="menu-header-text">رشد و فروش</span>
        </li>
        <li class="menu-item" data-page="sales-boost">
            <a href="javascript:void(0);" class="menu-link menu-toggle">
                <i class="menu-icon icon-feather-send"></i>
                <div class="text-truncate">افزایش فروش</div>
            </a>
            <ul class="menu-sub">
                <li class="menu-item" data-page="sales-boost-requests">
                    <a href="{{ route('admin.sales-boost.requests') }}" class="menu-link">
                        <div class="text-truncate">درخواست‌ها</div>
                    </a>
                </li>
                <li class="menu-item" data-page="sales-boost-settings">
                    <a href="{{ route('admin.sales-boost.settings') }}" class="menu-link">
                        <div class="text-truncate">تنظیمات و قیمت‌گذاری</div>
                    </a>
                </li>
            </ul>
        </li>
        <li class="menu-item" data-page="membership">
            <a href="javascript:void(0);" class="menu-link menu-toggle">
                <i class="menu-icon icon-feather-gift"></i>
                <div class="text-truncate">{{ ___('Membership') }}</div>
            </a>
            <ul class="menu-sub">
                <li class="menu-item" data-page="membership-plans">
                    <a href="{{ route('admin.plans.index') }}" class="menu-link">
                        <div class="text-truncate">{{ ___('Membership Plans') }}</div>
                    </a>
                </li>
                <li class="menu-item" data-page="sms-credit-packages">
                    <a href="{{ route('admin.sms-credit-packages.index') }}" class="menu-link">
                        <div class="text-truncate">پکیج‌های پیامکی</div>
                    </a>
                </li>
                <li class="menu-item" data-page="sms-charge-requests">
                    <a href="{{ route('admin.sms-charge-requests.index') }}" class="menu-link">
                        <div class="text-truncate">درخواست شارژ پیامکی</div>
                    </a>
                </li>
                <li class="menu-item" data-page="plan-options">
                    <a href="{{ route('admin.planoption.index') }}" class="menu-link">
                        <div class="text-truncate">{{ ___('Plan Options') }}</div>
                    </a>
                </li>
                <li class="menu-item" data-page="coupons">
                    <a href="{{ route('admin.coupons.index') }}" class="menu-link">
                        <div class="text-truncate">{{ ___('Coupon Codes') }}</div>
                    </a>
                </li>
                <li class="menu-item" data-page="taxes">
                    <a href="{{ route('admin.taxes.index') }}" class="menu-link">
                        <div class="text-truncate">{{ ___('Taxes') }}</div>
                    </a>
                </li>
            </ul>
        </li>

        <li class="menu-header small text-uppercase">
            <span class="menu-header-text">مالی</span>
        </li>
        <li class="menu-item" data-page="transactions">
            <a href="{{ route('admin.transactions.index') }}" class="menu-link">
                <i class="menu-icon icon-feather-credit-card"></i>
                <div class="text-truncate">{{ ___('Transactions') }}</div>
            </a>
        </li>
        <li class="menu-item" data-page="settlements">
            <a href="{{ route('admin.transactions.settlements') }}" class="menu-link">
                <i class="menu-icon icon-feather-dollar-sign"></i>
                <div class="text-truncate">{{ ___('Settlements') }}</div>
            </a>
        </li>
        <li class="menu-item" data-page="salary">
            <a href="{{ route('admin.salary.index') }}" class="menu-link">
                <i class="menu-icon icon-feather-briefcase"></i>
                <div class="text-truncate">{{ ___('Salary Payment') }}</div>
            </a>
        </li>
        <li class="menu-item" data-page="sales-rep-withdrawals">
            <a href="{{ route('admin.sales-rep-withdrawals.index') }}" class="menu-link">
                <i class="menu-icon icon-feather-credit-card"></i>
                <div class="text-truncate">{{ ___('Sales Rep Withdrawals') }}</div>
            </a>
        </li>
        <li class="menu-item" data-page="gateways">
            <a href="{{ route('admin.gateways.index') }}" class="menu-link">
                <i class="menu-icon icon-feather-server"></i>
                <div class="text-truncate">{{ ___('Payment Gateways') }}</div>
            </a>
        </li>

        <li class="menu-header small text-uppercase">
            <span class="menu-header-text">محتوا و بازاریابی</span>
        </li>
        <li class="menu-item" data-page="blog">
            <a href="javascript:void(0);" class="menu-link menu-toggle">
                <i class="menu-icon icon-feather-file-text"></i>
                <div class="text-truncate">{{ ___('Blog') }}</div>
            </a>
            <ul class="menu-sub">
                <li class="menu-item" data-page="all-blogs">
                    <a href="{{ route('admin.blogs.index') }}" class="menu-link">
                        <div class="text-truncate">{{ ___('Blogs') }}</div>
                    </a>
                </li>
                <li class="menu-item" data-page="blog-post">
                    <a href="{{ route('admin.blogs.create') }}" class="menu-link">
                        <div class="text-truncate">{{ ___('Add New') }}</div>
                    </a>
                </li>
                <li class="menu-item" data-page="blog-cat">
                    <a href="{{ route('admin.blog.category.index') }}" class="menu-link">
                        <div class="text-truncate">{{ ___('Categories') }}</div>
                    </a>
                </li>
                <li class="menu-item" data-page="blog-comments">
                    <a href="{{ route('admin.blog.comments.index') }}" class="menu-link">
                        <div class="text-truncate">{{ ___('Comments') }}</div>
                        @if ($totalUnapprovedComments)
                            <span class="badge rounded-pill bg-danger ms-auto">{{ $totalUnapprovedComments }}</span>
                        @endif
                    </a>
                </li>
            </ul>
        </li>
        <li class="menu-item" data-page="testimonials">
            <a href="{{ route('admin.testimonials.index') }}" class="menu-link">
                <i class="menu-icon icon-feather-star"></i>
                <div class="text-truncate">{{ ___('Testimonials') }}</div>
            </a>
        </li>
        <li class="menu-item" data-page="pages">
            <a href="{{ route('admin.pages.index') }}" class="menu-link">
                <i class="menu-icon icon-feather-file"></i>
                <div class="text-truncate">{{ ___('Pages') }}</div>
            </a>
        </li>
        <li class="menu-item" data-page="faqs">
            <a href="{{ route('admin.faqs.index') }}" class="menu-link">
                <i class="menu-icon icon-feather-help-circle"></i>
                <div class="text-truncate">{{ ___('FAQs') }}</div>
            </a>
        </li>
        <li class="menu-item" data-page="advertisements">
            <a href="{{ route('admin.advertisements.index') }}" class="menu-link">
                <i class="menu-icon icon-feather-monitor"></i>
                <div class="text-truncate">{{ ___('Advertisements') }}</div>
            </a>
        </li>
        <li class="menu-item" data-page="subscribers">
            <a href="{{ route('admin.subscriber.index') }}" class="menu-link">
                <i class="menu-icon icon-feather-at-sign"></i>
                <div class="text-truncate">{{ ___('Subscribers') }}</div>
            </a>
        </li>
        <li class="menu-item" data-page="email-template">
            <a href="{{ route('admin.mailtemplates.index') }}" class="menu-link">
                <i class="menu-icon icon-feather-mail"></i>
                <div class="text-truncate">{{ ___('Email Templates') }}</div>
            </a>
        </li>

        <li class="menu-header small text-uppercase">
            <span class="menu-header-text">تنظیمات سامانه</span>
        </li>
        <li class="menu-item" data-page="settings">
            <a href="{{ route('admin.settings.index') }}" class="menu-link">
                <i class="menu-icon icon-feather-settings"></i>
                <div class="text-truncate">{{ ___('Settings') }}</div>
            </a>
        </li>
        <li class="menu-item" data-page="templates">
            <a href="{{ route('admin.templates.index') }}" class="menu-link">
                <i class="menu-icon icon-feather-tablet"></i>
                <div class="text-truncate">{{ ___('Templates') }}</div>
            </a>
        </li>
        <li class="menu-item" data-page="menu-templates">
            <a href="{{ route('admin.menu-templates.index') }}" class="menu-link">
                <i class="menu-icon icon-feather-layout"></i>
                <div class="text-truncate">قالب‌های منوی دیجیتال</div>
            </a>
        </li>
        <li class="menu-item" data-page="plugins">
            <a href="{{ route('admin.plugins.index') }}" class="menu-link">
                <i class="menu-icon far fa-puzzle-piece"></i>
                <div class="text-truncate">{{ ___('Plugins') }}</div>
            </a>
        </li>
        <li class="menu-item" data-page="languages">
            <a href="{{ route('admin.languages.index') }}" class="menu-link">
                <i class="menu-icon icon-feather-globe"></i>
                <div class="text-truncate">{{ ___('Languages') }}</div>
            </a>
        </li>

        <li class="menu-header small text-uppercase">
            <span class="menu-header-text">حساب کاربری</span>
        </li>
        <li class="menu-item" data-page="logout">
            <a href="javascript:void(0);" class="menu-link" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                <i class="menu-icon icon-feather-log-out"></i>
                <div class="text-truncate">{{ ___('Logout') }}</div>
            </a>
            <form id="logout-form" class="d-inline" action="{{ route('logout') }}" method="POST">
                @csrf
            </form>
        </li>
        <li class="menu-header hide-arrow small">
            <span class="menu-header-text">{{ ___('Version') }} {{ config('appinfo.version') }}</span>
        </li>
    </ul>
</aside>
