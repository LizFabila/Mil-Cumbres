{{-- C17 · Completa tu registro (primera vez que se entra con Google)
     Tablas: personas, roles
     Google ya mandó nombre, apellidos y correo. Aquí la persona los confirma,
     agrega su teléfono (opcional) y acepta el aviso de privacidad.
--}}

@extends('layouts.app')

@section('titulo', 'Completa tu registro')

@push('estilos')
<link rel="stylesheet"
      href="{{ \App\Support\Temas::hoja('registro-milcumbres.css') }}">
<link rel="stylesheet"
      href="{{ \App\Support\Temas::hoja('google-milcumbres.css') }}">
@endpush

@section('contenido')

<div class="mc-registro">

    <div class="mc-registro__layout">

        {{-- 01 · PANEL FOTOGRÁFICO --}}

        <section class="mc-registro__visual"
                 aria-label="Descubre Mil Cumbres">

            <img
                class="mc-registro__imagen"
                src="{{ config('milcumbres.imagenes.acceso') }}"
                alt="Paisaje natural de Valle de Bravo"
                fetchpriority="high"
            >

            <div class="mc-registro__overlay"></div>

            <div class="mc-registro__visual-top">

                <a href="{{ route('inicio') }}"
                   class="mc-registro__regresar">
                    <span aria-hidden="true">←</span>
                    Volver al inicio
                </a>

                <span class="mc-registro__visual-indice">
                    MIL CUMBRES
                </span>

            </div>

            <div class="mc-registro__visual-centro">

                <span class="mc-registro__eyebrow
                             mc-registro__eyebrow--claro">
                    <span class="mc-registro__linea"></span>
                    YA CASI ESTÁS DENTRO
                </span>

                <h2>
                    Un paso más
                    <em>y comienza</em>
                    tu historia.
                </h2>

            </div>

            <div class="mc-registro__visual-footer">
                <span>VALLE DE BRAVO · MÉXICO</span>
                <span>NATURALEZA / BIENESTAR / CULTURA</span>
            </div>

        </section>


        {{-- 02 · FORMULARIO --}}

        <section class="mc-registro__contenido">

            <div class="mc-registro__contenedor">

                <div class="mc-registro__marca">
                    <div>
                        <strong>MIL CUMBRES</strong>
                        <small>TURISMO REGENERATIVO</small>
                    </div>
                </div>

                <div class="mc-registro__encabezado">

                    <span class="mc-registro__eyebrow">
                        <span class="mc-registro__linea"></span>
                        REGISTRO CON GOOGLE
                    </span>

                    <h1>
                        Completa
                        <em>tu registro.</em>
                    </h1>

                    <p>
                        Tomamos tu nombre y tu correo de Google.
                        Revisa que estén bien, agrega tu teléfono si quieres
                        y acepta el aviso de privacidad para crear tu cuenta.
                    </p>

                </div>

                <x-avisos />

                <form
                    method="POST"
                    action="{{ route('google.guardar') }}"
                    class="mc-registro__form"
                    novalidate
                >

                    @csrf

                    {{-- DATOS PERSONALES --}}

                    <fieldset class="mc-registro__grupo">

                        <legend>Información personal</legend>

                        <div class="mc-registro__grid">

                            <div class="mc-registro__campo mc-registro__campo--completo">
                                <label for="nombre">
                                    Nombre(s)
                                    <span class="mc-registro__requerido">*</span>
                                </label>
                                <input
                                    @class(['mc-registro__input', 'es-invalido' => $errors->has('nombre')])
                                    type="text" id="nombre" name="nombre"
                                    value="{{ old('nombre', $google['nombre']) }}"
                                    maxlength="60" autocomplete="given-name" required
                                >
                                @error('nombre')
                                    <span class="mc-registro__error" role="alert">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="mc-registro__campo">
                                <label for="ap">
                                    Apellido paterno
                                    <span class="mc-registro__requerido">*</span>
                                </label>
                                <input
                                    @class(['mc-registro__input', 'es-invalido' => $errors->has('ap')])
                                    type="text" id="ap" name="ap"
                                    value="{{ old('ap', $google['ap']) }}"
                                    maxlength="60" autocomplete="family-name"
                                    placeholder="Apellido paterno" required
                                >
                                @error('ap')
                                    <span class="mc-registro__error" role="alert">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="mc-registro__campo">
                                <label for="am">
                                    Apellido materno
                                    <small>(opcional)</small>
                                </label>
                                <input
                                    @class(['mc-registro__input', 'es-invalido' => $errors->has('am')])
                                    type="text" id="am" name="am"
                                    value="{{ old('am', $google['am']) }}"
                                    maxlength="60" placeholder="Apellido materno"
                                >
                                @error('am')
                                    <span class="mc-registro__error" role="alert">{{ $message }}</span>
                                @enderror
                            </div>

                        </div>

                    </fieldset>


                    {{-- CONTACTO --}}

                    <fieldset class="mc-registro__grupo">

                        <legend>Información de contacto</legend>

                        <div class="mc-registro__grid">

                            <div class="mc-registro__campo">
                                <span class="mc-registro__etiqueta-fija">Correo de Google</span>
                                <div class="mc-google__correo">{{ $google['email'] }}</div>
                            </div>

                            <div class="mc-registro__campo">
                                <label for="telefono">
                                    Teléfono
                                    <small>(10 dígitos, opcional)</small>
                                </label>
                                <input
                                    @class(['mc-registro__input', 'es-invalido' => $errors->has('telefono')])
                                    type="tel" id="telefono" name="telefono"
                                    value="{{ old('telefono') }}"
                                    inputmode="numeric" pattern="[0-9]{10}" maxlength="10"
                                    autocomplete="tel-national" placeholder="5512345678"
                                >
                                @error('telefono')
                                    <span class="mc-registro__error" role="alert">{{ $message }}</span>
                                @enderror
                            </div>

                        </div>

                    </fieldset>


                    {{-- AVISO DE PRIVACIDAD --}}

                    <div class="mc-registro__privacidad">

                        <label class="mc-registro__checkbox">

                            <input type="checkbox" name="aviso" value="1" @checked(old('aviso'))>

                            <span>
                                He leído y acepto el
                                <a href="{{ route('privacidad') }}">aviso de privacidad</a>.

                                <small class="mc-registro__checkbox-nota">
                                    Al marcar esta casilla consientes el tratamiento
                                    de tus datos para las finalidades necesarias,
                                    incluidos el nombre y el correo que recibimos de Google.
                                </small>
                            </span>

                        </label>

                        @error('aviso')
                            <span class="mc-registro__error" role="alert">{{ $message }}</span>
                        @enderror

                    </div>


                    <div class="mc-registro__acciones">

                        <button class="mc-registro__submit" type="submit">
                            <span>Crear mi cuenta</span>
                            <span aria-hidden="true">↗</span>
                        </button>

                        <p>
                            ¿No eres tú?
                            <a href="{{ route('registro') }}">Regístrate con otro correo</a>.
                        </p>

                    </div>

                </form>

            </div>

        </section>

    </div>

</div>

@endsection
