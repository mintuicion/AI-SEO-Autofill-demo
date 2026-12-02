🇬🇧 [Read in English](README.md)

# AI SEO Autofill (Demo)

**Plugin de WordPress que rellena con IA (Google Gemini) la palabra clave, el título SEO y la meta description de entradas, páginas, productos de WooCommerce, categorías y etiquetas, en segundo plano. Funciona con Yoast SEO o Rank Math.**

`PHP` · `WordPress` · `WooCommerce` · `Yoast SEO` · `Rank Math` · `Action Scheduler` · `Gemini API`

> Versión de demostración reducida de un plugin propio, publicada como portafolio.
> Todos los derechos reservados: consulta [LICENSE](LICENSE). *Reduced demo of a proprietary plugin, published for evaluation only.*

<!-- Añade aquí una captura o un GIF, por ejemplo: ![Ajustes](docs/ajustes.png) -->

## Qué hace

1. Busca las entradas, páginas, productos, categorías o etiquetas en los que falta alguno de los campos SEO o sociales.
2. Pide a **Google Gemini** un objeto JSON con una palabra clave, un título SEO (máx. 60 caracteres) y una meta description (120–150 caracteres) y un título y descripción sociales.
3. Elige la imagen social (destacada → galería del producto → primera imagen del contenido → miniatura de la categoría), sin usar IA.
4. Valida y limpia el resultado (sin HTML, recortado en límite de palabra) y, si la descripción es demasiado larga, pide al modelo que la acorte.
5. Rellena los campos de X (Twitter), el título de migas de pan y, con Rank Math, palabras clave secundarias.
6. Guarda los campos en el plugin SEO activo (Yoast SEO o Rank Math, detección automática) — *post meta* para el contenido y meta de taxonomía para categorías y etiquetas — y pide a Yoast que reconstruya el indexable para que el cambio se vea al instante.

Todo se ejecuta **en segundo plano** con Action Scheduler: las tareas se escalonan para respetar el límite por minuto de la capa gratuita de Gemini y los fallos se reintentan con esperas crecientes.

## Biblioteca de medios

También puede rellenar el **título, el texto alternativo, la leyenda y la descripción** de las imágenes de la biblioteca de medios, con Gemini mirando una copia reducida de la imagen (funciona sin plugin SEO). En la demo se hace por lotes y con una acción en lote, y cuenta para el límite de la demo.

## Qué puedes revisar aquí

- **Arquitectura:** PHP orientado a objetos, clase `final` con patrón *singleton*, constantes para claves de opciones, *hooks* y campos meta de cada plugin SEO, tras una pequeña capa de abstracción (un único flujo para contenido y términos, Yoast y Rank Math).
- **Seguridad:** comprobación de capacidades (`manage_options`, `edit_products`), *nonces* en cada acción de administración, saneado de entradas (`sanitize_*`) y escapado de salidas (`esc_*`, `wp_kses_post`).
- **Gestión de la clave de API:** puede definirse en `wp-config.php` (`WCSAID_API_KEY`) con prioridad sobre la base de datos; la clave guardada nunca se vuelve a imprimir, solo una máscara.
- **Robustez:** extracción tolerante del JSON de la respuesta, una ronda de autocorrección cuando la meta description es demasiado larga, reintentos con *backoff* (hasta 5) y un mensaje claro para los límites de la capa gratuita (HTTP 429).
- **Integración con WordPress / WooCommerce:** Action Scheduler (acciones asíncronas y únicas, agrupadas), Settings API, `admin_post_*`, acciones en lote de los listados de contenido, acciones de fila en términos, *transients* para el resultado de la prueba y reconstrucción del indexable de Yoast.
- **Experiencia de administración:** panel de progreso (barra, tiempo restante estimado, tiempo medio de la IA), recarga automática mientras hay cola, una prueba que no guarda nada, tabla de errores y sección de ayuda integrada.
- **Internacionalización:** todos los textos de la interfaz pasan por la API i18n de WordPress con *text domain*, plantilla `.pot` y traducción al español incluida; el idioma de salida de los textos SEO generados se toma por defecto del idioma del sitio.
- **Coexistencia:** prefijos propios (`WCSAID`, `wcsaid_*`) para convivir con la versión completa en el mismo sitio.

## Límites de la demo

- Como máximo **10 elementos** procesados en total y **3 por lote o prueba**.
- **Nunca sobrescribe** textos que ya existan.
- Sin relleno automático al guardar contenido y sin comando WP-CLI.
- Un único proveedor de IA (Google Gemini).

## La versión completa (privada)

La versión completa es un producto aparte y no forma parte de este repositorio. Incluye:

- Relleno automático al crear o editar contenido, categorías o etiquetas.
- Lotes sin límite y acciones en lote manuales para regenerar (sobrescribir) textos existentes.
- Un comando WP-CLI (`wp wcsai run`) con opciones de prueba y sobrescritura.

Si te interesa, estaré encantado de enseñártela o de hablar de una licencia comercial.

## Requisitos

WordPress 6.5+, PHP 7.4+, **WooCommerce** (aporta Action Scheduler), **Yoast SEO o Rank Math** y una clave de API de Google Gemini (gratis en [aistudio.google.com/apikey](https://aistudio.google.com/apikey)).

## Instalación (solo para evaluación)

En un WordPress **local o de pruebas**: *Plugins → Añadir nuevo → Subir plugin* con el zip de la carpeta `ai-seo-autofill-demo/`, actívalo y en *Ajustes → AI SEO Autofill (Demo)* pega la clave de Gemini. Usa primero *Probar con 3 elementos*: no guarda nada.

La interfaz es traducible: está escrita en inglés y sigue el idioma de tu WordPress. Se incluye la traducción al español (cualquier idioma `es_*` la usa).

## Estructura

```
ai-seo-autofill-demo/
├── ai-seo-autofill-demo.php
└── languages/
    ├── ai-seo-autofill-demo.pot          # plantilla para nuevas traducciones
    ├── ai-seo-autofill-demo-es_ES.po     # español (editable)
    └── ai-seo-autofill-demo-es_ES.mo     # español (compilado)
```

## Licencia y uso comercial

Todos los derechos reservados. Consulta el archivo [LICENSE](LICENSE).
Si te interesa usar el plugin en un sitio web o adquirir una licencia
comercial, contáctame en **[mintuicion.com](https://mintuicion.com)**.
El uso sin autorización puede dar lugar a reclamaciones, incluida la
solicitud de retirada (DMCA / notificación de infracción) a hostings y
plataformas.

## Autor

**Juan Jiménez-Castellanos-Carmona** (Mintuicion) · [mintuicion.com](https://mintuicion.com)
