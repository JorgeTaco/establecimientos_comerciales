<x-layout titulo="Conecta con comercios locales">
    <section class="portada-piloto portada-comercial" aria-labelledby="titulo-portada">
        <div>
            <h1 id="titulo-portada">Conecta tus productos con comercios locales de Latacunga</h1>
            <p class="portada-piloto__texto">Encuentra negocios que reciben proveedores, ofrece tus productos y acompaña cada oportunidad hasta la venta.</p>
            <div class="portada-piloto__acciones">
                <a class="boton" href="{{ route('establecimientos.index') }}">Explorar comercios</a>
                @guest
                    <a class="boton boton--secundario" href="{{ route('login') }}">Ingresar a mi cuenta</a>
                @endguest
            </div>
        </div>

        <ol class="portada-comercial__pasos" aria-label="Cómo funciona">
            <li><span aria-hidden="true">1</span> Explora comercios en el mapa</li>
            <li><span aria-hidden="true">2</span> Envía tu propuesta</li>
            <li><span aria-hidden="true">3</span> Da seguimiento hasta tu primer pedido</li>
        </ol>
    </section>

    <section class="portada-piloto__recorridos" aria-label="Qué puedes hacer">
        <div class="bento">
            <article class="tarjeta portada-piloto__rol">
                <h2>Productor o emprendedor</h2>
                <p>Registra tus productos, encuentra comercios que puedan venderlos y da seguimiento a tus propuestas.</p>
            </article>
            <article class="tarjeta portada-piloto__rol">
                <h2>Comercio</h2>
                <p>Publica las condiciones de compra de tu negocio, recibe propuestas de productores locales y responde las que te interesen.</p>
            </article>
        </div>
    </section>
</x-layout>
