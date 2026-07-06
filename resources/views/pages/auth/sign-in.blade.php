<?php

use App\Classes\Hook;
use App\Classes\Output;

Hook::action( 'ns.before-login-fields', new Output );
Hook::action( 'ns.after-login-fields', new Output );
?>
@extends( 'layout.base' )

@section( 'layout.base.header' )
<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;700;800&display=swap');
    body {
        font-family: 'Inter', sans-serif;
        overflow: hidden;
    }

    .slider-container {
        position: relative;
        width: 100%;
        height: 100%;
        overflow: hidden;     
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15); 
        background: linear-gradient(135deg, #e0f2ff, #c1dfff);
        transition: all 0.5s ease-in-out; 
    }

    .slides-wrapper {
        position: relative;
        width: 100%;
        height: 100%;
        overflow: hidden;
        color: white;
    }

    .slide {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-size: cover;
        background-position: center;
        color: white;
        display: flex;
        flex-direction: column;
        justify-content: flex-end;
        padding: 2.5rem 3rem;
        opacity: 0;
        transition: opacity 1s ease-in-out;
        z-index: 1;
    }

    .slide.active {
        opacity: 1;
        z-index: 2;
    }

    .slide::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.4);
        z-index: 1;
    }

    .slide-text {
        position: relative;
        z-index: 2;
    }

    .slider-nav {
        position: absolute;
        bottom: 2.5rem;
        left: 3rem;
        display: flex;
        gap: 0.75rem;
        z-index: 3;
    }

    .nav-dot {
        width: 0.625rem;
        height: 0.625rem;
        border-radius: 50%;
        background-color: rgba(255, 255, 255, 0.4);
        transition: all 0.3s ease;
        cursor: pointer;
    }

    .nav-dot.active {
        background-color: #f97316;
        transform: scale(1.25);
    }

    #page-container {
        background-color: #ffffffff;
    }

    #sign-in-box, #sign-in-box-mobile {
        box-shadow: 
            0 25px 50px -12px rgba(0, 0, 0, 0.25),
            0 10px 25px -8px rgba(0, 0, 0, 0.2),
            0 4px 6px -4px rgba(0, 0, 0, 0.1) !important;
        border: 1px solid rgba(255, 255, 255, 0.2);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        background: linear-gradient(145deg, rgba(255, 255, 255, 0.95), rgba(255, 255, 255, 0.9));
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    #sign-in-box:hover, #sign-in-box-mobile:hover {
        box-shadow: 
            0 30px 60px -12px rgba(0, 0, 0, 0.3),
            0 15px 30px -8px rgba(0, 0, 0, 0.25),
            0 6px 8px -4px rgba(0, 0, 0, 0.15);
        transform: translateY(-2px);
    }

    @media (max-width: 767px) {
        body {
            overflow: auto;
        }
        
        .slider-nav {
            bottom: 1rem;
            left: 1rem;
        }
        
        .slide {
            padding: 1rem 1.5rem;
            justify-content: center;
        }
        
        .slide-text h2 {
            font-size: 1.25rem;
        }
        
        .slide-text p {
            font-size: 0.875rem;
            margin-top: 0.5rem;
        }
    }

    @media (min-width: 1024px) {
        #sign-in-box {
            max-width: 520px !important;
        }
    }
</style>
@endsection

@section( 'layout.base.body' )
    <div id="page-container" class="liquid-background h-screen w-full relative flex flex-col md:flex-row">

        <div class="flex md:hidden flex-col w-full min-h-screen bg-white">
            <div class="w-full min-h-[150px] max-h-[250px] mb-1">
                <div class="slider-container">
                    <div class="slides-wrapper"></div>
                    <div class="slider-nav"></div>
                </div>
            </div>
            <div class="w-full flex items-center justify-center p-4 bg-white py-4">
                <div id="sign-in-box-mobile" class="w-full max-w-sm bg-white backdrop-blur-2xl rounded-3xl p-6 space-y-4 shadow-2xl border border-gray-200">
                    <div class="flex justify-center">
                        @if ( ns()->option->get( 'ns_store_square_logo' ) )
                            <img class="h-20 w-auto rounded-2xl" src="{{ ns()->option->get( 'ns_store_square_logo' ) }}" alt="Logo Toko">
                        @else
                            <img class="h-12 w-auto" src="{{ asset( 'images/BizeraPOS.png' ) }}" alt="Bizera Logo">
                        @endif
                    </div>
                    <div class="text-center">
                        <h1 class="text-xl font-bold text-black tracking-tight">Masuk Aplikasi</h1>
                        <p class="text-gray-500 text-sm mt-1">Kelola Aplikasi</p>
                    </div>
                    <x-session-message></x-session-message>
                    <ns-login
                        :show-recovery-link="true"
                        :show-register-button="{{ ns()->option->get( 'ns_customers_can_register', 'false' ) === 'true' ? 'true' : 'false' }}">
                    </ns-login>
                </div>
            </div>
        </div>

        <div class="hidden md:flex w-full h-full text-white">
            <div class="w-full md:w-1/2 h-full">
                <div class="slider-container">
                    <div class="slides-wrapper"></div>
                    <div class="slider-nav"></div>
                </div>
            </div>

            <div class="w-full md:w-1/2 h-full flex items-center justify-center p-4 lg:p-8">
                <div id="sign-in-box" class="w-full bg-white backdrop-blur-2xl rounded-3xl p-10 lg:p-12 space-y-8">
                    <div class="flex justify-center">
                         @if ( ns()->option->get( 'ns_store_square_logo' ) )
                            <img class="h-28 w-auto rounded-2xl" src="{{ ns()->option->get( 'ns_store_square_logo' ) }}" alt="Logo Toko">
                        @else
                            <img class="h-16 w-auto" src="{{ asset( 'images/BizeraPOS.png' ) }}" alt="Bizera Logo">
                        @endif
                    </div>
                    <div class="text-center">
                        <h1 class="text-3xl font-bold text-black tracking-tight">Masuk Aplikasi</h1>
                        <p class="text-gray-500 text-base mt-2">Kelola Aplikasi</p>
                    </div>
                    <x-session-message></x-session-message>
                    <ns-login
                        :show-recovery-link="true"
                        :show-register-button="{{ ns()->option->get( 'ns_customers_can_register', 'false' ) === 'true' ? 'true' : 'false' }}">
                    </ns-login>
                </div>
            </div>
        </div>
    </div>
@endsection

@section( 'layout.base.footer' )
    @parent
    {!! Hook::filter( 'ns-login-footer', new Output ) !!}
    @vite([ 'resources/ts/auth.ts' ])

    <script>
        // Script tidak perlu diubah.
        document.addEventListener('DOMContentLoaded', function() {
            const slideData = [
                {
                    image: 'https://images.unsplash.com/photo-1556742502-ec7c0e9f34b1?q=80&w=1974&auto=format&fit=crop',
                    title: 'Kelola Produk dengan Mudah',
                    description: 'Atur inventaris, tambahkan produk baru, dan perbarui stok hanya dengan beberapa klik.'
                },
                {
                    image: 'https://images.unsplash.com/photo-1556155092-490a1ba16284?q=80&w=2070&auto=format&fit=crop',
                    title: 'Analisis Penjualan Real-time',
                    description: 'Dapatkan wawasan mendalam dari data penjualan Anda untuk membuat keputusan yang lebih baik.'
                },
                {
                    image: 'https://images.unsplash.com/photo-1556155092-490a1ba16284?q=80&w=2070&auto=format&fit=crop',
                    title: 'Layanan Pelanggan Terintegrasi',
                    description: 'Jawab pertanyaan pelanggan dan kelola dukungan langsung dari dasbor Anda.'
                }
            ];

            const slidesWrappers = document.querySelectorAll('.slides-wrapper');
            const navWrappers = document.querySelectorAll('.slider-nav');
            
            slidesWrappers.forEach((slidesWrapper, containerIndex) => {
                const navWrapper = navWrappers[containerIndex];
                let slides = [];
                let navDots = [];
                let currentSlide = 0;
                let slideInterval;

                function buildSlider() {
                    slidesWrapper.innerHTML = '';
                    navWrapper.innerHTML = '';
                    slideData.forEach((data, index) => {
                        const slide = document.createElement('div');
                        slide.className = 'slide';
                        slide.style.backgroundImage = `url('${data.image}')`;
                        const slideText = document.createElement('div');
                        slideText.className = 'slide-text';
                        slideText.innerHTML = `<h2 class="text-2xl font-bold text-white">${data.title}</h2><p class="mt-2 text-slate-200">${data.description}</p>`;
                        slide.appendChild(slideText);
                        slidesWrapper.appendChild(slide);
                        slides.push(slide);
                        const navDot = document.createElement('div');
                        navDot.className = 'nav-dot';
                        navDot.addEventListener('click', () => {
                            goToSlide(index);
                            resetInterval();
                        });
                        navWrapper.appendChild(navDot);
                        navDots.push(navDot);
                    });
                }

                function goToSlide(index) {
                    if (index === currentSlide) return;
                    slides[currentSlide].classList.remove('active');
                    navDots[currentSlide].classList.remove('active');
                    currentSlide = index;
                    slides[currentSlide].classList.add('active');
                    navDots[currentSlide].classList.add('active');
                }

                function nextSlide() {
                    const nextIndex = (currentSlide + 1) % slides.length;
                    goToSlide(nextIndex);
                }

                function resetInterval() {
                    clearInterval(slideInterval);
                    slideInterval = setInterval(nextSlide, 5000);
                }

                buildSlider();
                slides[0].classList.add('active');
                navDots[0].classList.add('active');
                resetInterval();
            });
        });
    </script>
@endsection