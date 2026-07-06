<div id="dashboard-header" class="w-full flex justify-between p-2 bg-[#015BB0] relative z-50">
    <div class="flex items-center">
        <div>
            <div @click="toggleSideMenu()" class="rounded-full h-10 w-10 cursor-pointer font-bold text-2xl justify-center items-center flex border ns-toggle-button text-white relative">
                <i :class="isSideMenuOpen ? 'opacity-0 rotate-90 scale-100' : 'opacity-100 rotate-0 scale-100'"
                   class="las la-bars absolute transition-all duration-300"></i>
                
                <i :class="isSideMenuOpen ? 'opacity-100 rotate-0 scale-100' : 'opacity-0 -rotate-90 scale-0'"
                   class="las la-times absolute transition-all duration-300"></i>
            </div>
        </div>
    </div>
    <div class="top-tools-side flex items-center -mx-2">
        <div class="px-2 text-white">
            <ns-notifications></ns-notifications>
        </div>
        <div class="px-2">
            <div @click="toggleMenu()" :class="menuToggled ? 'toggled shadow-lg rounded-t-lg' : 'untoggled rounded-lg'" class="
                ns-avatar
                w-32 md:w-56 flex flex-col border py-2 justify-center cursor-pointer text-white">
                <ns-avatar 
                    display-name="{{ Auth::user()->username }}"
                    url="{{ Auth::user()->attribute ? Auth::user()->attribute->avatar_link : asset( 'images/user.png' ) }}"></ns-avatar>
            </div>
            <div class="relative">
                <div v-cloak class="w-32 md:w-56 shadow-lg flex z-10 absolute -mb-2 rounded-br-lg rounded-bl-lg overflow-hidden bg-white" v-if="menuToggled">
                    <ul class="w-full ns-vertical-menu">
                        @if ( Gate::allows([ 'manage.profile' ]) )
                        <li><a class="flex items-center px-3 py-2 text-gray-800 transition-colors" href="{{ ns()->route( 'ns.dashboard.users.profile' ) }}"><i class="las text-lg mr-2 la-user-tie"></i> {{ __( 'Profile' ) }}</a></li>
                        @endif
                        <li><a class="flex items-center px-3 py-2 text-gray-800 transition-colors" href="{{ ns()->route( 'ns.logout' ) }}"><i class="las text-lg mr-2 la-sign-out-alt"></i> {{ __( 'Logout' ) }}</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>