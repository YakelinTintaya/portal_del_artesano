@extends('layouts.app')

@section('title', 'Iniciar Sesión | Portal del Artesano Cusco')

@section('content')
<div class="container" style="padding-top: 40px; padding-bottom: 60px; max-width: 480px;">
    <div style="background-color: var(--color-white); border: 1px solid var(--color-cream-border); border-radius: var(--radius-md); padding: 32px; box-shadow: var(--shadow-sm);">
        <div style="text-align: center; margin-bottom: 24px;">
            <div style="font-size: 2.5rem; margin-bottom: 8px;" aria-hidden="true">❖</div>
            <h1 style="font-family: var(--font-serif); font-size: 1.8rem; color: var(--color-charcoal-dark);">
                Acceso al Portal
            </h1>
            <p style="font-size: 0.88rem; color: var(--color-charcoal-muted); margin-top: 4px;">
                Ingresa con tu correo registrado para continuar.
            </p>
        </div>

        <form action="{{ route('login.post') }}" method="POST">
            @csrf

            <div class="form-group">
                <label for="correo" class="form-label">Correo Electrónico:</label>
                <input type="email" 
                       name="correo" 
                       id="correo" 
                       class="form-control" 
                       value="{{ old('correo') }}" 
                       required 
                       autofocus 
                       placeholder="ejemplo@portalartesano.pe">
                @error('correo')
                    <span style="font-size: 0.8rem; color: var(--color-danger); display: block; margin-top: 4px;">
                        {{ $message }}
                    </span>
                @enderror
            </div>

            <div class="form-group">
                <label for="password" class="form-label">Contraseña:</label>
                <div class="password-input-wrapper">
                    <input type="password" 
                           name="password" 
                           id="password" 
                           class="form-control" 
                           required 
                           placeholder="••••••••"
                           autocomplete="current-password">
                    <button type="button" 
                            class="btn-toggle-password" 
                            id="toggle-password" 
                            aria-label="Mostrar u ocultar contraseña" 
                            title="Mostrar u ocultar contraseña">
                        <!-- Icono Ojito Abierto (por defecto visible) -->
                        <svg class="eye-icon eye-open" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                        <!-- Icono Ojito Tachado / Oculto -->
                        <svg class="eye-icon eye-closed" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="display: none;">
                            <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                            <line x1="1" y1="1" x2="23" y2="23"></line>
                        </svg>
                    </button>
                </div>
                @error('password')
                    <span style="font-size: 0.8rem; color: var(--color-danger); display: block; margin-top: 4px;">
                        {{ $message }}
                    </span>
                @enderror
            </div>

            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; font-size: 0.85rem;">
                <label style="display: flex; align-items: center; gap: 6px; cursor: pointer;">
                    <input type="checkbox" name="remember" value="1">
                    Recordarme en este dispositivo
                </label>
            </div>

            <button type="submit" class="btn btn-primary btn-block" style="padding: 12px;">
                Entrar al Sistema
            </button>
        </form>

        <div style="text-align: center; margin-top: 24px; padding-top: 18px; border-top: 1px solid var(--color-cream-border); font-size: 0.88rem;">
            ¿Aún no tienes cuenta? 
            <a href="{{ route('register') }}" style="color: var(--color-terracotta); font-weight: 600;">
                Regístrate aquí
            </a>
        </div>

        {{-- ⚡ Selector Rápido Demo 1-Click (Portal del Artesano Cusco) --}}
        <div style="margin-top: 24px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: var(--radius-md); padding: 18px; box-shadow: var(--shadow-sm);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                <span style="font-weight: 700; font-size: 0.92rem; color: var(--color-charcoal-dark); display: flex; align-items: center; gap: 6px;">
                    <span style="color: #f59e0b;">⚡</span> Acceso Rápido Demo (1-Click)
                </span>
                <span style="font-size: 0.72rem; font-weight: 700; background: #e0f2fe; color: #0369a1; padding: 2px 8px; border-radius: 999px;">
                    Portal del Artesano
                </span>
            </div>
            <p style="font-size: 0.78rem; color: var(--color-charcoal-muted); margin-bottom: 14px; line-height: 1.35;">
                Haz clic en cualquier rol para rellenar automáticamente las credenciales oficiales y entrar:
            </p>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 12px;">
                <!-- 1. Repartidor Express -->
                <button type="button" 
                        class="demo-role-btn" 
                        onclick="fillDemoLogin('repartidor@portalartesano.pe', 'secret123', this)"
                        style="background: #eff6ff; border: 1.5px solid #bfdbfe; border-radius: 8px; padding: 10px 12px; text-align: left; cursor: pointer; transition: all 0.2s ease;">
                    <div style="font-weight: 700; font-size: 0.84rem; color: #1e40af; display: flex; align-items: center; gap: 5px;">
                        <span>🛵</span> Repartidor
                    </div>
                    <div style="font-size: 0.73rem; color: #3b82f6; margin-top: 2px;">
                        Reparto Express Cusco
                    </div>
                </button>

                <!-- 2. Tienda / Taller -->
                <button type="button" 
                        class="demo-role-btn" 
                        onclick="fillDemoLogin('edwin@portalartesano.pe', 'secret123', this)"
                        style="background: #fefce8; border: 1.5px solid #fef08a; border-radius: 8px; padding: 10px 12px; text-align: left; cursor: pointer; transition: all 0.2s ease;">
                    <div style="font-weight: 700; font-size: 0.84rem; color: #854d0e; display: flex; align-items: center; gap: 5px;">
                        <span>🏛️</span> Tienda / Taller
                    </div>
                    <div style="font-size: 0.73rem; color: #ca8a04; margin-top: 2px;">
                        Don Edwin Quispe
                    </div>
                </button>

                <!-- 3. Cliente Comprador -->
                <button type="button" 
                        class="demo-role-btn" 
                        onclick="fillDemoLogin('turista@gmail.com', 'secret123', this)"
                        style="background: #fdf2f8; border: 1.5px solid #fbcfe8; border-radius: 8px; padding: 10px 12px; text-align: left; cursor: pointer; transition: all 0.2s ease;">
                    <div style="font-weight: 700; font-size: 0.84rem; color: #9d174d; display: flex; align-items: center; gap: 5px;">
                        <span>🛍️</span> Cliente Demo
                    </div>
                    <div style="font-size: 0.73rem; color: #db2777; margin-top: 2px;">
                        Comprador Turista
                    </div>
                </button>

                <!-- 4. Administrador HUB -->
                <button type="button" 
                        class="demo-role-btn" 
                        onclick="fillDemoLogin('admin@portalartesano.pe', 'secret123', this)"
                        style="background: #f0fdf4; border: 1.5px solid #bbf7d0; border-radius: 8px; padding: 10px 12px; text-align: left; cursor: pointer; transition: all 0.2s ease;">
                    <div style="font-weight: 700; font-size: 0.84rem; color: #166534; display: flex; align-items: center; gap: 5px;">
                        <span>🛡️</span> Administrador
                    </div>
                    <div style="font-size: 0.73rem; color: #16a34a; margin-top: 2px;">
                        HUB Central Cusco
                    </div>
                </button>
            </div>

            <div style="text-align: center; font-size: 0.75rem; color: var(--color-charcoal-muted); margin-top: 6px;">
                Contraseña compartida: <code>secret123</code>
            </div>
        </div>
    </div>
</div>

<script>
    function fillDemoLogin(email, pass, btnElement) {
        var emailInput = document.getElementById('correo');
        var passInput = document.getElementById('password');

        if (emailInput && passInput) {
            emailInput.value = email;
            passInput.value = pass;

            // Feedback visual en inputs
            emailInput.style.borderColor = 'var(--color-terracotta)';
            passInput.style.borderColor = 'var(--color-terracotta)';
            emailInput.style.backgroundColor = '#fffbeb';
            passInput.style.backgroundColor = '#fffbeb';

            setTimeout(function() {
                emailInput.style.backgroundColor = '';
                passInput.style.backgroundColor = '';
                emailInput.style.borderColor = '';
                passInput.style.borderColor = '';
            }, 600);

            // Resaltar botón seleccionado
            document.querySelectorAll('.demo-role-btn').forEach(function(b) {
                b.style.transform = 'none';
                b.style.boxShadow = 'none';
            });
            if (btnElement) {
                btnElement.style.transform = 'translateY(-2px)';
                btnElement.style.boxShadow = '0 4px 10px rgba(0,0,0,0.12)';
            }
        }
    }
</script>
@endsection
