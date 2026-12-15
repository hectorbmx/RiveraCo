# PE-09 · Pantallas especiales y móvil

15 de diciembre de 2026 · Entorno local · Navegador interno de Codex

## Resultados

- Se comprobaron acceso, registro, recuperación y privacidad en ambos temas. El botón de acceso oscuro usa amarillo con texto azul para distinguirse de la tarjeta.
- En la plantilla administrativa el menú lateral se superpone al contenido por debajo de 768 px. A 390 px el área principal ocupó el ancho disponible. Se verificaron el cambio desde escritorio con el menú contraído, el cierre por botón y Escape y la devolución del foco.
- Se renderizaron las vistas Blade de perfil, administración, restablecimiento, confirmación, verificación y reporte diario con datos ficticios. Se comprobó que el reporte abierto en otra pestaña adoptara el cambio de tema sin recargar. La tabla vacía quedó dentro del ancho disponible a 320 px.
- La impresión suspende la clase oscura y recupera la preferencia vigente al terminar. Se ocultan los controles de navegación. Se mantuvieron las plantillas independientes de PDF, correos y exportaciones.

## Verificación y límites

Pasaron la compilación de Vite, la caché de vistas Blade, la revisión UTF-8 de los archivos modificados y las seis pruebas de `node --test tests/js/theme.test.js`.

La sesión previa había expirado. Las pruebas con datos ficticios cubren presentación e interacción local. Para PE-10 queda verificar con sesión activa el perfil y el reporte con filas reales, incluyendo el cambio de tema dentro del marco. Revisar también la vista previa de impresión con varias páginas. No se enviaron formularios ni se generaron documentos fiscales.
