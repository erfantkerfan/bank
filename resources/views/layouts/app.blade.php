<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="/img/icon.webp" type="image/gif">
    <title dir="rtl">{{ config('app.name') }}</title>

    <!-- Styles -->
    @include('layouts.styles')
    @yield('head')
</head>
<body class="bg">
    <nav class="navbar navbar-expand-md navbar-dark bank-navbar">
        <div class="container-fluid">
            <div class="navbar-header">

                <!-- Collapsed Hamburger -->
                <button type="button" class="navbar-toggler collapsed" data-bs-toggle="collapse" data-bs-target="#app-navbar-collapse" aria-controls="app-navbar-collapse" aria-expanded="false">
                    <span class="visually-hidden">Toggle Navigation</span>
                    <span class="navbar-toggler-icon"></span>
                </button>

                <!-- Branding Image -->
                <a dir="rtl" class="navbar-brand" href="{{ url('/') }}">
                    {{ config('app.name') }}
                </a>
            </div>

            <div class="collapse navbar-collapse" id="app-navbar-collapse" style="direction: rtl; max-height: fit-content">
                <!-- Right Side Of Navbar -->
                <ul class="navbar-nav ms-auto">
                    @guest
                        <li><a class="nav-link" href="{{ route('login') }}">ورود</a></li>
                    @else
                        @if (Auth::user()->is_admin == 1 || Auth::user()->is_super_admin == 1)
                            <li class="dropdown">
                                <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown" role="button" aria-expanded="false" aria-haspopup="true">
                                    ابزارها
                                </a>
                                <ul class="dropdown-menu">
                                    @if (Auth::user()->is_admin == 1)
                                        <li class="text-center">
                                            <a class="dropdown-item" href="{{ route('notification') }}">اعلان ها</a>

                                            <a class="dropdown-item" href="{{ route('config') }}">تماس با ما و قوانین</a>

                                            <a class="dropdown-item" href="{{ route('slider') }}">اسلایدر</a>

                                            <a class="dropdown-item" href="{{ route('expense') }}">هزینه های صندوق</a>

                                            <a class="dropdown-item" href="{{ route('register') }}">ثبت اطلاعات عضو</a>

                                            <a class="dropdown-item" href="{{ route('database') }}" onclick="return confirm('آیا از دانلود دیتابیس اطمینان دارید؟')" >
                                                <x-icon name="download" />
                                                دانلود دیتابیس
                                            </a>
                                            @endif
                                            @if (Auth::user()->is_super_admin == 1)
                                                <form method="POST" action="{{ route('unverified') }}"
                                                        onsubmit="return confirm('فرآیند به طور اتوماتیک هر ساعت انجام می‌شود. دستی انجام شود؟')">
                                                    @csrf
                                                    <button type="submit" class="btn btn-link">تایید تراکنش های زرین پال</button>
                                                </form>
                                            @endif
                                        </li>
                                </ul>
                            </li>
                        @endif
                        @if (Auth::user()->is_admin==1)
                            <li>
                                <a class="nav-link" href="{{ route('request') }}">
                                    <div class="badge">
                                        {{App\Request::where('is_proved','=','0')->count()}}
                                    </div>
                                    درخواست های رسمی
                                </a>
                            </li>

                            <li>
                                <a class="nav-link" href="{{ route('notes') }}">
                                    <div class="badge">
                                        {{App\User::where('note','!=',null)->count()+App\User::where('user_note','!=',null)->count()}}
                                    </div>
                                    پیام ها
                                </a>
                            </li>

                            <li class="dropdown">
                                <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown" role="button" aria-expanded="false" aria-haspopup="true">
                                    اقساط فعال
                                </a>
                                <ul class="dropdown-menu">

                                    <li class="text-center">

                                        <a class="dropdown-item" href="{{ route('normal_instalments') }}">
                                            <div class="badge">
                                                {{App\User::where('instalment','!=',null)->count()}}
                                            </div>
                                            عادی
                                        </a>

                                        <a class="dropdown-item" href="{{ route('force_instalments') }}">
                                            <div class="badge">
                                                {{App\User::where('instalment_force','!=',null)->count()}}
                                            </div>
                                            ضروری
                                        </a>

                                    </li>
                                </ul>
                            </li>

                            <li class="dropdown">
                                <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown" role="button" aria-expanded="false" aria-haspopup="true">
                                    تایید تراکنش ها
                                </a>
                                <ul class="dropdown-menu">

                                    <li class="text-center">

                                        <a class="dropdown-item" href="{{ route('unproved1') }}">
                                            <div class="badge">
                                                {{App\Payment::where('is_proved','=','0')->count()}}
                                            </div>
                                            پرداخت ها
                                        </a>

                                        <a class="dropdown-item" href="{{ route('unproved2') }}">
                                            <div class="badge">
                                                {{App\Loan::where('is_proved','=','0')->count()}}
                                            </div>
                                            قرض الحسنه ها
                                        </a>

                                        <a class="dropdown-item" href="{{ route('unproved3') }}">
                                            <div class="badge">
                                                {{App\Onlinepayment::with('payment')
                                                ->whereHas('payment', function($query)
                                                {
                                                    $query->whereNull('delay');
                                                })->count()}}
                                            </div>
                                            امتیاز پرداخت به موقع آنلاین
                                        </a>
                                    </li>
                                </ul>
                            </li>

                            <li class="dropdown">
                                <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown" role="button" aria-expanded="false" aria-haspopup="true">
                                    صفحه مدیریت
                                </a>
                                <ul class="dropdown-menu">
                                    <li class="text-center">

                                        <a class="dropdown-item" href="{{ route('admin') }}">مدیریت کاربران</a>

                                        <a class="dropdown-item" href="{{ route('admin_transaction') }}">مدیریت خلاصه تراکنش ها</a>

                                        <a class="dropdown-item" href="{{ route('loan_report') }}">گزارش وام های اعطایی</a>

                                    </li>
                                </ul>
                            </li>

                            <li></li>
                        @endif


                        <li> <a class="nav-link" href="{{ route('home') }}">تراکنش ها</a></li>

                        <li class="dropdown">
                            <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown" role="button" aria-expanded="false" aria-haspopup="true">
                                {{ Auth::user()->username }}
                            </a>
                            <ul class="dropdown-menu">
                                <li class="text-center">
                                    <a class="dropdown-item" href="#">نسخه {{config('app.version')}}<x-icon name="git" /></a>

                                    <a class="dropdown-item" href="#">{{Str::before(Verta::now(),' ')}}:امروز <x-icon name="calendar3" /></a>

                                    <a class="dropdown-item" href="#">{{Request::getClientIp()}}:IP<x-icon name="geo-alt-fill" /></a>

                                    <a class="dropdown-item" href="{{route('setpassword_form')}}" style="color: green">تغییر رمز عبور<x-icon name="key-fill" /></a>

                                    <a class="dropdown-item" style="color: red" href="{{ route('logout') }}"
                                        onclick="event.preventDefault();
                                        document.getElementById('logout-form').submit();">
                                        خروج
                                        <x-icon name="box-arrow-right" />
                                    </a>
                                    <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
                                    {{ csrf_field() }}
                                    </form>

                                </li>
                            </ul>
                        </li>
                    @endguest
                </ul>
            </div>
        </div>
    </nav>
    
        @if (session()->has('reconciliation_status'))
            <div class="alert alert-info text-center" role="status" dir="rtl">{{ session('reconciliation_status') }}</div>
        @endif
        @yield('content')
        <script src="{{ asset('vendor/bootstrap-5.3.9/bootstrap.bundle.min.js') }}"></script>
        <script src="{{ asset('vendor/autonumeric-4.10.10/autoNumeric.min.js') }}"></script>
        <script src="{{ asset('js/bank.js') }}"></script>
        @yield('js')

</body>
</html>
