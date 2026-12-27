<?php
/**
 * Spanish strings of the FFTA import module.
 */

// Menu and update page
$lang['MenuTitle'] = 'Importación FFTA';
$lang['MenuImport'] = 'Importar competiciones';
$lang['MenuUpdate'] = 'Actualización del módulo';
$lang['UpdateTitle'] = 'Importación FFTA — Actualización del módulo';
$lang['BackHome'] = 'Volver a la importación';

// Page
$lang['PageTitle'] = 'Importar competiciones en ianseo';
$lang['Intro'] = 'Crea en ianseo competiciones ya disputadas, a partir de su archivo de resultados o de una copia de seguridad de Result\'Arc. No se crea nada antes de su comprobación, y una competición existente nunca se modifica.';
$lang['IntroTxt'] = 'Archivo de resultados (TXT) de la FFTA: arqueros, clubes, puntuaciones, puestos, duelos.';
$lang['IntroZip'] = 'Copia de seguridad de Result\'Arc (ZIP): sola o con el TXT de la misma competición. Aporta las dianas, los adversarios y el nombre de la competición.';
$lang['Drop'] = 'Elija los archivos o suéltelos aquí (varios a la vez)';
$lang['NoLicences'] = 'El archivo de licencias francesas no está cargado en este ianseo. Un TXT no lo necesita, pero los arqueros de una copia de seguridad sola solo tendrían su número de licencia: cárguelo antes (menú Participantes, sincronización de los licenciados).';
$lang['Found'] = 'Competiciones encontradas';
$lang['CheckAll'] = 'Marcar todo';
$lang['ColDate'] = 'Fechas';
$lang['ColName'] = 'Competición';
$lang['ColCode'] = 'Código';
$lang['ColContent'] = 'Contenido';
$lang['Create'] = 'Crear en ianseo ({$a})';
$lang['Limits'] = 'No se importan, porque no están en ninguno de los dos archivos: las flechas y los equipos. Los puestos son los del archivo.';

// Progress
$lang['Reading'] = 'Lectura de los archivos ({$a})…';
$lang['Checking'] = 'Comprobación {$a[n]} de {$a[t]}…';
$lang['Creating'] = 'Creación {$a[n]} de {$a[t]}: {$a[name]}…';
$lang['Summary'] = 'Creadas: {$a[n]} de {$a[t]}.';
$lang['Done'] = 'Creada.';
$lang['Open'] = 'Abrir';
$lang['Remove'] = 'Quitar';
$lang['Failed'] = 'El servidor no ha respondido como se esperaba. Inténtelo de nuevo con menos archivos.';
$lang['NetError'] = 'No se puede contactar con el servidor.';

// Content of a competition
$lang['Archers'] = 'Arqueros: {$a}';
$lang['Sessions'] = 'Turnos: {$a}';
$lang['Extra'] = 'Fuera de clasificación: {$a}';
$lang['Matches'] = 'Duelos: {$a}';
$lang['Calendar'] = 'Calendario federativo';
$lang['Choose'] = 'Prueba del calendario…';
$lang['Twin'] = 'Ya está en ianseo con este código: {$a[code]} – {$a[name]}. Cambie el código para crearla por segunda vez.';
$lang['TwinSame'] = 'Probablemente ya está en ianseo: {$a[code]} – {$a[name]} (misma fecha, mismo organizador, misma disciplina).';
$lang['SameEvent'] = 'Otro archivo de la lista tiene la misma fecha, el mismo organizador y la misma disciplina, con otros resultados. Cree solo una de ellas.';
$lang['Duplicate'] = 'ya está en la lista.';
$lang['TooBig'] = 'archivo demasiado grande para este servidor.';

// Search in the federation's calendar (SYNCHRO_FFTA module)
$lang['Search'] = 'Buscar en el calendario federativo';
$lang['Searching'] = 'Búsqueda en el calendario federativo…';
$lang['SearchDone'] = 'Encontradas en el calendario: {$a[n]} de {$a[t]}.';
$lang['SearchLogin'] = 'Conéctese antes a la federación, en la página de creación de una competición desde el calendario, y repita la búsqueda.';
$lang['SearchError'] = 'El calendario no está disponible por el momento.';

// Disciplines
$lang['DiscS'] = 'Sala 18 m';
$lang['DiscT'] = 'Tiro al aire libre';
$lang['DiscC'] = 'Tiro de campo';
$lang['Disc3'] = 'Tiro 3D';
$lang['DiscB'] = 'Beursault';
$lang['Para'] = 'paraarquería';

// Warnings
$lang['NoteTeams'] = 'Líneas de equipos no importadas: {$a}. El archivo de resultados solo contiene el nombre de los equipos.';
$lang['NoteSessions'] = 'El archivo no indica los turnos: se numeran según el número de tirada de cada arquero.';
$lang['NoteOther'] = 'La copia de seguridad no corresponde a este archivo de resultados: no se ha utilizado. Impórtela sola si es necesario.';
$lang['NoteRefused'] = 'Resultados de duelos no importados porque el adversario no es seguro: {$a[n]} ({$a[e]}). Se conservan los puestos finales.';
$lang['NoteNames'] = 'Arqueros que no están en el archivo de licencias, importados con su número de licencia como nombre: {$a}.';
$lang['NoteCalendar'] = 'No se encuentra en el calendario federativo guardado en este servidor: no contará como oficial.';
$lang['NoteChoice'] = 'Varias pruebas del calendario federativo coinciden: elija la correcta debajo del código. Si no, no contará como oficial.';

// Errors
$lang['ErrRight'] = 'No tiene permiso para crear una competición en este servidor.';
$lang['ErrUpload'] = 'El archivo no se ha recibido. Elíjalo de nuevo.';
$lang['ErrNotFfta'] = 'No es un archivo de resultados de la FFTA.';
$lang['ErrTeams'] = 'Este archivo solo contiene equipos: no hay ningún arquero que importar.';
$lang['ErrClass'] = 'Categorías desconocidas en el reglamento francés: {$a}.';
$lang['ErrNature'] = 'ianseo no tiene reglas para la disciplina «Tir Nature»: esta competición no se puede importar.';
$lang['ErrDiscipline'] = 'Disciplina no admitida: {$a}.';
$lang['ErrMixed'] = 'Este archivo mezcla varias disciplinas.';
$lang['ErrEmpty'] = 'Ningún resultado en este archivo.';
$lang['ErrValue'] = 'Línea {$a[n]}: el valor {$a[v]} es imposible en una competición. Este archivo está dañado o sus columnas están desplazadas.';
$lang['ErrZip'] = 'Este archivo ZIP no se puede leer: puede estar dañado.';
$lang['ErrNotBackup'] = 'Este archivo ZIP no es una copia de seguridad de Result\'Arc.';
$lang['ErrBackup'] = 'Esta copia de seguridad de Result\'Arc está incompleta.';
$lang['ErrBackupVersion'] = 'Esta copia procede de una versión de Result\'Arc que este módulo no conoce. Utilice mejor el archivo de resultados (TXT).';
$lang['ErrCode'] = 'Dé un código a la competición: de 1 a 8 letras o cifras, con punto o guion si hace falta.';
$lang['ErrCodeTaken'] = 'El código {$a} ya se utiliza en ianseo. Elija otro.';
$lang['ErrCreate'] = 'ianseo no ha podido crear la competición.';
