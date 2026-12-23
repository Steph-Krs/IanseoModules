<?php
/** Spanish strings of the international TXT module. See en.php for the reference list. */

// Menu and update page
$lang['MenuTitle'] = 'TXT internacional';
$lang['MenuExport'] = 'Exportar una competición internacional';
$lang['MenuLicences'] = 'Archivo de licencias FFTA';
$lang['MenuUpdate'] = 'Actualización del módulo';
$lang['UpdateTitle'] = 'TXT internacional — Actualización del módulo';
$lang['BackHome'] = 'Volver a las competiciones';

// Steps
$lang['PageTitle'] = 'Archivo de resultados FFTA de una competición internacional';
$lang['Step1'] = 'Elegir la competición';
$lang['Step2'] = 'Comprobar los arqueros';
$lang['Step3'] = 'Descargar el archivo';

// Step 1
$lang['Season'] = 'Temporada';
$lang['Filter'] = 'Buscar';
$lang['ShowAll'] = 'Mostrar también las competiciones sin arqueros franceses';
$lang['ByAddress'] = 'O pegar la dirección (o el número) de la competición en el sitio de World Archery:';
$lang['Open'] = 'Abrir';
$lang['ColDates'] = 'Fechas';
$lang['ColCompetition'] = 'Competición';
$lang['ColPlace'] = 'Lugar';
$lang['ColDiscipline'] = 'Disciplina';
$lang['ColFrench'] = 'Arqueros franceses';
$lang['Choose'] = 'Elegir';
$lang['AlreadyDone'] = 'archivo ya preparado';
$lang['Disc1'] = 'Aire libre';
$lang['Disc2'] = 'Sala';
$lang['Disc3'] = 'Campo';
$lang['Disc4'] = '3D';
$lang['Counting'] = 'Buscando los arqueros franceses… quedan {$a} competiciones';
$lang['CountFailed'] = 'World Archery no ha respondido para {$a} competiciones (marcadas «?»).';
$lang['NoFrench'] = 'Ninguna competición con arqueros franceses.';

// Download from World Archery
$lang['LoadTitle'] = 'Lectura de los resultados en World Archery';
$lang['LoadStart'] = 'Leyendo la competición…';
$lang['LoadArchers'] = 'Arqueros leídos: {$a}';
$lang['LoadError'] = 'La lectura se ha detenido. Compruebe la conexión a internet y vuelva a empezar.';

// Step 2
$lang['NArchers'] = '{$a} resultados franceses';
$lang['Reload'] = 'volver a leer en World Archery';
$lang['AskTitle'] = 'Arqueros por comprobar: {$a}';
$lang['AskHelp'] = 'La licencia de estos arqueros no se ha encontrado con certeza. Marque la correcta; su elección se guarda para las próximas competiciones.';
$lang['AbroadTitle'] = 'Arqueros extranjeros con licencia FFTA: {$a}';
$lang['AbroadHelp'] = 'Estos arqueros representan a otro país, pero un titular de licencia tiene el mismo nombre, el mismo sexo y la misma fecha de nacimiento. Marque la licencia para añadir el arquero al archivo; su elección se guarda para las próximas competiciones.';
$lang['AskSkip'] = 'Un arquero sin elección no se incluye en el archivo.';
$lang['BornOn'] = 'nacido/a el {$a}';
$lang['WaProfile'] = 'página de World Archery';
$lang['NoProposal'] = 'Ninguna licencia se parece a este arquero.';
$lang['LostLicence'] = 'La licencia {$a}, utilizada la última vez, no está en el archivo de licencias actual.';
$lang['OtherLicence'] = 'Otro número de licencia:';
$lang['LeaveOut'] = 'No incluir en el archivo (sin licencia FFTA)';
$lang['LeaveOutAbroad'] = 'No incluir en el archivo';
$lang['AllFound'] = 'Se han reconocido todos los arqueros: nada que comprobar.';
$lang['MakeFile'] = 'Preparar el archivo';
$lang['WillReplace'] = 'Ya se preparó un archivo para esta competición: será sustituido.';
$lang['OkTitle'] = 'Arqueros reconocidos: {$a}';
$lang['okHelp'] = 'Para corregir un arquero, cambie el número de licencia; vacíelo para no incluirlo en el archivo.';
$lang['DiffHelp'] = 'En naranja: lo que difiere entre World Archery y el archivo de licencias.';
$lang['NDiff'] = '{$a} de ellos con una diferencia';
$lang['Sex0'] = 'hombre';
$lang['Sex1'] = 'mujer';
$lang['OutTitle'] = 'Arqueros excluidos: {$a}';
$lang['outHelp'] = 'Para volver a incluir un arquero en el archivo, escriba su número de licencia.';
$lang['ColWa'] = 'En World Archery';
$lang['ColLicence'] = 'Licencia';
$lang['ColFfta'] = 'En el archivo de licencias';

// Step 3
$lang['Download'] = 'Descargar {$a}';
$lang['SameName'] = 'El nombre del archivo solo depende de la disciplina: entréguelo antes de descargar el de otra competición y no lo cambie de nombre.';
$lang['File_std'] = 'Arqueros sin discapacidad';
$lang['File_para'] = 'Arqueros para';
$lang['NLines'] = '{$a} líneas de arqueros';
$lang['LinesMissing'] = '{$a} arqueros inscritos no están en el archivo';
$lang['NotesTitle'] = 'Antes de entregar el archivo';
$lang['NotesNone'] = 'Nada que señalar: el archivo está completo.';
$lang['Note_left'] = 'Arqueros excluidos, sin licencia FFTA ({$a}):';
$lang['Note_foreign'] = 'Arqueros extranjeros con licencia FFTA, sin respuesta en el paso 2 y por tanto ausentes del archivo ({$a}):';
$lang['Note_category'] = 'Arqueros excluidos, categoría desconocida en el reglamento francés ({$a}):';
$lang['Note_golds'] = 'Número de 10 y de 9 no disponible, escrito 0 ({$a}):';
$lang['Note_nodist'] = 'Puntuación de cada distancia no disponible, columnas vacías ({$a}):';
$lang['Note_format'] = 'Distancia y diana no indicadas por World Archery, tomadas del reglamento francés; categorías ({$a}):';
$lang['Note_early'] = 'Duelos anteriores a los 1/32 de final, para los que el archivo no tiene columna: {$a}.';
$lang['BackCheck'] = 'Corregir los arqueros';
$lang['Preview'] = 'Contenido de {$a}';
$lang['PvLicence'] = 'Licencia';
$lang['PvName'] = 'Nombre';
$lang['PvClub'] = 'Club';
$lang['PvAge'] = 'Categoría de edad';
$lang['PvClass'] = 'Categoría de tiro';
$lang['PvBow'] = 'Arco';
$lang['PvScore'] = 'Puntuación';
$lang['PvGolds'] = '10 / 9';
$lang['PvDistance'] = 'Distancia o piqueta';
$lang['PvQual'] = 'Puesto en la clasificación';
$lang['PvFinal'] = 'Puesto final';
$lang['PvDuels'] = 'Duelos';

// Licence file
$lang['NoLicences'] = 'Ningún archivo de licencias en ianseo: cárguelo primero.';
$lang['LicState'] = '{$a[n]} licencias FFTA en ianseo, archivo cargado el {$a[d]}.';
$lang['LicStateNoDate'] = '{$a[n]} licencias FFTA en ianseo, fecha de carga desconocida.';
$lang['LicReplace'] = 'Cargar un archivo más reciente';
$lang['LicHelp'] = 'Elija el archivo «parametres_ianseo.ffta» descargado del espacio de directivos de la FFTA. Sustituye las licencias ya presentes en ianseo. Cargue uno reciente antes de cada exportación: un arquero con licencia posterior no se encontraría.';
$lang['LicLoad'] = 'Cargar';
$lang['LicWait'] = 'Cargando, menos de un minuto…';
$lang['LicLoaded'] = '{$a} licencias cargadas.';
$lang['LicNoFile'] = 'No se ha recibido ningún archivo.';
$lang['LicTooBig'] = 'El archivo supera el tamaño aceptado por este servidor.';
$lang['LicBadFile'] = 'No es el archivo de licencias de la FFTA: no se ha modificado nada.';

// Errors
$lang['ErrApi'] = 'World Archery no responde. Compruebe la conexión a internet y vuelva a intentarlo.';
$lang['ErrNoComp'] = 'World Archery no tiene ninguna competición con este número.';
$lang['ErrDiscipline'] = 'Esta disciplina no está contemplada (solo aire libre, sala, campo y 3D).';
$lang['ErrNoFrench'] = 'Ningún resultado utilizable de un arquero francés o con licencia en Francia en esta competición.';
$lang['ErrAddress'] = 'Ningún número de competición en esta dirección.';
$lang['ErrExpired'] = 'Hay que volver a leer los resultados en World Archery.';
$lang['ErrNobody'] = 'Ningún arquero para incluir en el archivo.';
$lang['ErrCodeTaken'] = 'Otra competición de ianseo ya utiliza el código de esta.';
$lang['ErrCreate'] = 'ianseo no ha podido crear la competición.';
$lang['ErrLicence'] = 'Licencia ausente del archivo de licencias: {$a}. Sus otras elecciones se han guardado.';
$lang['ErrExport'] = 'La exportación de ianseo no ha dado el archivo.';
