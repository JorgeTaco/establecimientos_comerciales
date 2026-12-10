@php($foto = old('foto_url', $fotoGuardada ?? ''))
<fieldset class="producto-foto" data-foto-guardada="{{ $fotoGuardada ?? '' }}">
    <legend>Fotografía del producto</legend>

    <div class="producto-foto__vista">
        <img id="foto-vista-previa" @if ($foto) src="{{ $foto }}" @else hidden @endif
            alt="Vista previa de la fotografía del producto" referrerpolicy="no-referrer">
        <p id="foto-sin-vista" @if ($foto) hidden @endif>Sin foto</p>
    </div>
    <p class="producto-foto__estado" id="foto-estado" role="status">
        {{ $foto && $foto === ($fotoGuardada ?? null) ? 'Foto guardada.' : 'La foto es opcional.' }}
    </p>

    <div class="campo">
        <label for="archivo_foto">{{ empty($fotoGuardada) ? 'Seleccionar foto' : 'Cambiar foto' }}</label>
        <input id="archivo_foto" name="archivo_foto" type="file" accept="image/jpeg,image/png,image/webp"
            aria-describedby="foto-formatos foto-estado">
        <p class="pista" id="foto-formatos">JPG, PNG o WebP. Hasta 4 MB.</p>
    </div>
    <details class="producto-foto__enlace" @if ($foto && $foto !== ($fotoGuardada ?? null)) open @endif>
        <summary>Usar un enlace a la foto</summary>
        <div class="campo">
            <label for="foto_url">Enlace directo a la imagen</label>
            <input id="foto_url" name="foto_url" type="url" maxlength="2048" value="{{ $foto }}">
        </div>
    </details>
    <button type="button" class="boton boton--secundario" id="foto-cancelar-cambio" hidden>Cancelar cambio de foto</button>
</fieldset>
