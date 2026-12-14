<!doctype html>
<html lang="{{ app()->getLocale() }}">
    <head>
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title dir="rtl">{{config('app.name')}}</title>
        <link rel="icon" href="/img/icon.webp" type="image/gif">

        <!-- Styles -->
        @include('layouts.styles')
        <style type="text/css">
            .contact-icon {
                display: inline-block;
                width: 30px;
                height: 30px;
                margin: 10px;
                vertical-align: middle;
                background-color: currentColor;
                mask: var(--icon) center / contain no-repeat;
            }
            .contact-telegram {
                color: #55acee;
                --icon: url("{{ asset('vendor/fontawesome-7.3.1/telegram.svg') }}");
            }
            .contact-yahoo {
                color: #430297;
                --icon: url("{{ asset('vendor/fontawesome-7.3.1/yahoo.svg') }}");
            }
            .footer {
                position: fixed;
                left: 0;
                bottom: 0;
                width: 100%;
                background: grey;
                color: white;
                text-align: center;
            }
            .flex-center {
                align-items: center;
                display: flex;
                justify-content: center;
            }
            .links > a {
                font-weight: 900;
                color: #ffffff;
                text-decoration: none;
            }
            .title {
                font-size: 84px;
            }

        </style>
    </head>
    <body class="bg welcome">
    <div class="container">

        <div>
            @auth
                <a class="float-end btn btn-primary links" href="{{ route('home') }}">{{Auth::user()->username}}</a>
            @else
                <a class="float-end btn btn-primary links" href="{{ route('login') }}">ورود اعضا</a>
            @endauth
        </div>

        <div>
            <button type="button" class="float-end btn btn-success" data-bs-toggle="modal" data-bs-target="#San" style="margin: 1%">
                تماس با ما
            </button>
        </div>

        <div>
            <button type="button" class="float-end btn btn-success" data-bs-toggle="modal" data-bs-target="#Law">
                قوانین و مقررات
            </button>
        </div>

        <!-- Modal -->
        <div class="modal fade" id="Law" tabindex="-1" aria-labelledby="Law-title" aria-hidden="true">
            <div class="modal-dialog">
                <!-- Modal content-->
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title" id="Law-title">قوانین و مقررات صندوق</h4>
                    </div>
                    <div class="modal-body" dir="rtl">
                        <h4 class="text-center" style="color:#0056b3">
                            <a href="https://san-ghaem.sbu.ac.ir/اساسنامه صندوق قائم نهایی سال 98.pdf" style="color: inherit;">
                                دانلود اساسنامه صندوق قائم نهایی سال 98
                            </a>
                            <br>
                            <br>
                        </h4>
                        @foreach($config_laws as $law)
                            <h4 class="text-center" style="color:#0056b3">
                                {!! nl2br(e(Str::before($law->text,','))) !!}
                            </h4>
                            <p class="text-end">
                                {!! nl2br(e(Str::after($law->text,','))) !!}
                            </p>
                        @endforeach
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-bs-dismiss="modal">بستن</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="San" tabindex="-1" aria-labelledby="San-title" aria-hidden="true">
            <div class="modal-dialog">
                <!-- Modal content-->
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title" id="San-title">تماس با ما</h4>
                    </div>
                    <div class="modal-body text-center" dir="rtl">
                        <p>
                            {!! nl2br(e($config_top->text)) !!}
                            <br>
                            ساعات کاری صندوق:
                            <table class="table" dir="rtl">
                                <thead class="table-dark">
                                <tr>
                                    <th scope="col" class="text-center">روز هفته</th>
                                    <th scope="col" class="text-center">شروع زمان</th>
                                    <th scope="col" class="text-center">پایان زمان</th>
                                </tr>
                                </thead>
                                <tbody>
                                @forelse($config_hours as $hour)
                                    <tr>
                                        <td>{{Str::before($hour->text,',')}}</td>
                                        <td>{{Str::before(Str::after($hour->text,','),',')}}</td>
                                        <td>{{Str::after(Str::after($hour->text,','),',')}}</td>
                                    </tr>
                                @empty
                                @endforelse
                                </tbody>
                            </table>
                            {!! nl2br(e($config_down->text)) !!}
                        </p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-bs-dismiss="modal">بستن</button>
                    </div>
                </div>
            </div>
        </div>

        {{--<div class="flex-center">--}}
            <div class="text-center">
                <div class="title">
                    <h2 dir="rtl">
                        صندوق قرض الحسنه حضرت قائم (عج)
                        <img src="/img/brand.webp" width="10%">
                    </h2>
                </div>
            </div>
        {{--</div>--}}

        <div class="col-md-7">
            <div id="myCarousel" data-bs-interval="2500" class="carousel slide" data-bs-ride="carousel">
                <!-- Indicators -->
                <div class="carousel-indicators">
                    @foreach($sliders as $slider)
                    <button type="button" data-bs-target="#myCarousel" data-bs-slide-to="{{ $loop->index }}"
                                @if($loop->first) class="active" aria-current="true" @endif aria-label="اسلاید {{ $loop->iteration }}"></button>
                    @endforeach
                </div>

                <!-- Wrapper for slides -->
                <div class="carousel-inner">
                    @forelse($sliders as $slider)
                        <div class="carousel-item {{ $loop->first ? ' active' : '' }}">
                            <img src="/img/slider/{{$slider->id}}.jpg" alt="{{$slider->name}}" style="width: 100%;height: 400px" onerror="this.src='/img/empty.webp';">
                            <div class="carousel-caption" style="color: black">
                                <h3>{{$slider->head}}</h3>
                                <p>{{$slider->body}}</p>
                            </div>
                        </div>
                    @empty
                        <div class="carousel-item active">
                            <img src="/img/empty.webp" alt="empty" style="width:100%;">
                        </div>
                    @endforelse
                </div>

                <!-- Left and right controls -->
                <a class="carousel-control-prev" href="#myCarousel" data-bs-slide="prev">
                    <span class="glyphicon glyphicon-chevron-left"></span>
                    <span class="visually-hidden">قبلی</span>
                </a>
                <a class="carousel-control-next" href="#myCarousel" data-bs-slide="next">
                    <span class="glyphicon glyphicon-chevron-right"></span>
                    <span class="visually-hidden">بعدی</span>
                </a>
            </div>
            <!-- disable Zarinpal badge -->
            <!-- <div class="text-center">
                <script src="https://www.zarinpal.com/webservice/TrustCode" type="text/javascript"></script>
            </div> -->
        </div>

        <div class="col-md-5 panel panel-primary text-center">
            <div class="panel-heading">اعلان های عمومی</div>
            @forelse ($notifications as $notification)
                <div dir="rtl" class="panel-body">{!! nl2br(e($notification->text)) !!}</div>
                <hr style="background-color:darkseagreen; height:2px;">
            @empty
                <div class="panel-body">اعلانی برای نمایش وجود ندارد</div>
            @endforelse
        </div>

        <footer class="footer">
            <strong>
                طراحی توسط
                <span class="glyphicon glyphicon-copyright-mark"></span>
                <button type="button" class="btn btn-primary btn-xs" data-bs-toggle="modal" data-bs-target="#Erfan_Gholizade">عرفان قلی زاده</button>
                نسخه
                {{config('app.version')}}
            </strong>
        </footer>

        <!-- Modal -->
        <div class="modal fade" id="Erfan_Gholizade" tabindex="-1" aria-labelledby="Erfan_Gholizade-title" aria-hidden="true">
            <div class="modal-dialog">
                <!-- Modal content-->
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title" id="Erfan_Gholizade-title">تماس با من</h4>
                    </div>
                    <div class="modal-body">
                        <p>
                        <span class="contact-icon contact-telegram" aria-hidden="true"></span>
                        <a style="text-decoration: none" href="https://t.me/erfantkerfan">تلگرام</a>
                        t.me/erfantkerfan
                        </p>


                        <p>
                        <span class="contact-icon contact-yahoo" aria-hidden="true"></span>
                        <a style="text-decoration: none" href="mailto:erfantkerfan@yahoo.com?subject=طراحی سایت">ایمیل</a>
                        erfantkerfan@yahoo.com
                        </p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-bs-dismiss="modal">بستن</button>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <script src="{{ asset('vendor/bootstrap-5.3.9/bootstrap.bundle.min.js') }}"></script>
    </body>
</html>
