<!-- Memanggil layout Auth yang sudah Anda buat -->
<x-layouts.auth title="Login Sistem">
    
    <div class="mb-8 text-center sm:text-left">
        <h1 class="text-2xl font-bold text-gray-900 mb-2">Selamat Datang Kembali</h1>
        <p class="text-gray-500 text-sm">Silakan masukkan alamat email dan kata sandi Anda untuk mengakses sistem RS X.</p>
    </div>

    <!-- Form Login menggunakan rute yang akan kita buat -->
    <form method="POST" action="{{ route('login.process') }}" class="space-y-5">
        @csrf
        
        <!-- Memanggil komponen Input untuk Email -->
        <x-forms.input 
            name="email" 
            type="email" 
            label="Alamat Email" 
            placeholder="nama@rsx.com" 
            icon="email" 
            :required="true" 
        />
            
        <!-- Memanggil komponen Input untuk Password -->
        <x-forms.input 
            name="password" 
            type="password" 
            label="Kata Sandi" 
            placeholder="••••••••" 
            icon="lock" 
            :required="true" 
        />

        <!-- Memanggil komponen Button untuk Submit -->
        <div class="pt-2">
            <x-ui.button variant="primary" type="submit" class="w-full">
                Masuk ke Sistem
            </x-ui.button>
        </div>
    </form>
    
</x-layouts.auth>