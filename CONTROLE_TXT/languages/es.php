<?php
/**
 * Spanish strings of the TXT check. Keys missing here fall back to the English
 * file, which holds the reference list.
 */

// Menu and update page
$lang['MenuTitle'] = 'Control del TXT';
$lang['MenuCheck'] = 'Comprobar el archivo TXT de la FFTA';
$lang['MenuUpdate'] = 'Actualización del módulo';
$lang['UpdateTitle'] = 'Control del TXT — Actualización del módulo';
$lang['BackToCheck'] = 'Volver al control del TXT';

// Page
$lang['PageTitle'] = 'Control del archivo de resultados FFTA (TXT)';
$lang['NotFrench'] = 'El archivo de resultados FFTA solo existe para las competiciones con el reglamento francés.';
$lang['LevelLabel'] = 'Archivo';
$lang['LevelS'] = 'Selectivo';
$lang['LevelSP'] = 'Selectivo para';
$lang['LevelN'] = 'Campeonato de Francia';
$lang['FileName'] = 'Nombre del archivo';
$lang['ArcherLines'] = 'Líneas de arqueros';
$lang['Verdict'] = 'Resultado';
$lang['VerdictOk'] = 'Nada impide el envío';
$lang['VerdictErrors'] = '{$a} problema(s) bloqueante(s)';
$lang['VerdictWarnings'] = 'Nada bloqueante, {$a} punto(s) que comprobar';
$lang['Counts'] = '{$a[e]} bloqueante(s), {$a[w]} que comprobar, {$a[i]} información(es)';
$lang['ReadOnlyNote'] = 'El archivo lo genera la exportación FFTA de ianseo, exactamente como se enviaría, y luego se relee. Esta página no modifica nada: cada problema indica la pantalla de ianseo donde se corrige; vuelva a comprobar después. La extranet hace sus propios controles al recibir el archivo.';
$lang['Sev_error'] = 'Bloqueante';
$lang['Sev_warning'] = 'Que comprobar';
$lang['Sev_info'] = 'Información';
$lang['HowToFix'] = 'Cómo corregir:';
$lang['OpenScreen'] = 'Abrir « {$a} »';
$lang['LineN'] = 'línea {$a}';
$lang['SessionTarget'] = 'sesión {$a[s]}, diana {$a[t]}';
$lang['HeadLine'] = 'Línea';
$lang['HeadArcher'] = 'Arquero';
$lang['HeadPlace'] = 'Sesión';
$lang['HeadDetail'] = 'Detalle';
$lang['ColumnN'] = 'columna {$a[n]} ({$a[name]})';
$lang['DetailGeneric'] = '{$a[column]}: « {$a[value]} »';

// Columns
$lang['ColDiscipline'] = 'disciplina';
$lang['ColLevel'] = 'nivel de competición';
$lang['ColType'] = 'tipo de campeonato';
$lang['ColLicence'] = 'n.º de licencia';
$lang['ColFamilyName'] = 'apellido';
$lang['ColGivenName'] = 'nombre';
$lang['ColCategory'] = 'categoría';
$lang['ColClass'] = 'categoría de ascenso';
$lang['ColSex'] = 'sexo';
$lang['ColWeapon'] = 'arco';
$lang['ColRating'] = 'nivel';
$lang['ColClubName'] = 'nombre del club';
$lang['ColClubCode'] = 'n.º de afiliación del club';
$lang['ColScore'] = 'puntuación';
$lang['ColGolds'] = 'oros';
$lang['ColTens'] = 'dieces';
$lang['ColNines'] = 'nueves';
$lang['ColDistance'] = 'distancia';
$lang['ColFace'] = 'diana';
$lang['ColDate'] = 'fecha de la competición';
$lang['ColVenue'] = 'lugar de la competición';
$lang['ColQualRank'] = 'puesto de clasificación';
$lang['ColDist1'] = 'puntuación 1.ª distancia';
$lang['ColDist2'] = 'puntuación 2.ª distancia';
$lang['ColDist3'] = 'puntuación 3.ª distancia';
$lang['ColDist4'] = 'puntuación 4.ª distancia';
$lang['ColMatchScore'] = 'puntuación {$a}';
$lang['ColMatchTie'] = 'flecha de desempate {$a}';
$lang['ColMatchOpponent'] = 'licencia del rival {$a}';
$lang['ColFinalRank'] = 'puesto final';
$lang['ColOfficial'] = 'categoría oficial';
$lang['ColWeaponUsed'] = 'arco utilizado';
$lang['ColShotNumber'] = 'número de tirada';
$lang['ColSession'] = 'número de sesión';
$lang['Phase32'] = '1/32 de final';
$lang['Phase16'] = '1/16 de final';
$lang['Phase8'] = 'octavos de final';
$lang['Phase4'] = 'cuartos de final';
$lang['Phase2'] = 'semifinal';
$lang['PhaseB'] = 'final de bronce';
$lang['PhaseG'] = 'final de oro';

// The file itself
$lang['Title_GEN_FAILED'] = 'La exportación FFTA de ianseo no generó el archivo';
$lang['Fix_GEN_FAILED'] = 'Abra la exportación FFTA con el mismo tipo de archivo: su página indica lo que falta (a menudo, ningún arquero tiene todavía puntuación).';
$lang['Title_GEN_NO_ARCHER'] = 'El archivo no contiene ningún arquero';
$lang['Fix_GEN_NO_ARCHER'] = 'Introduzca las puntuaciones y compruebe el archivo elegido (arqueros con o sin discapacidad).';
$lang['Title_FILE_NAME'] = 'Nombre de archivo rechazado por la extranet';
$lang['Detail_FILE_NAME'] = 'Archivo « {$a[value]} »: « {$a[f_commitee]} » contiene « {$a[commitee]} », no un número de afiliación de 7 cifras.';
$lang['Fix_FILE_NAME'] = 'En los detalles de la competición, escriba en « {$a[f_commitee]} » el número de afiliación del club organizador (7 cifras, por ejemplo 0835123): el nombre del archivo se forma con él.';
$lang['Title_FILE_EOL'] = 'Finales de línea que no son de Windows';
$lang['Fix_FILE_EOL'] = 'El archivo lo escribe ianseo: nada que cambiar en la competición, comuníquelo al equipo de ianseo.';
$lang['Title_COL_COUNT'] = 'Línea con un número de columnas incorrecto';
$lang['Detail_COL_COUNT'] = '{$a[value]} columnas en lugar de 52: un nombre, un nombre de club o el lugar contiene un tabulador.';
$lang['Fix_COL_COUNT'] = 'Vuelva a escribir el nombre y el club del arquero: un tabulador copiado de una hoja de cálculo desplaza todas las columnas siguientes.';

// Header
$lang['Title_HDR_FORMAT'] = 'Línea de cabecera mal formada';
$lang['Detail_HDR_FORMAT'] = 'Línea {$a[line]}: « {$a[value]} »';
$lang['Fix_HDR_FORMAT'] = 'La cabecera la escribe ianseo: comuníquelo al equipo de ianseo.';
$lang['Title_HDR_RESP_NONE'] = 'Ningún juez responsable en el archivo';
$lang['Fix_HDR_RESP_NONE'] = 'En los oficiales de la competición, añada los jueces con su número de licencia y dé al presidente del jurado la función « {$a[f_chair]} ».';
$lang['Title_HDR_RESP_IMPLICIT'] = 'Ningún juez tiene la función « juez responsable »: ianseo tomó el primero';
$lang['Detail_HDR_RESP_IMPLICIT'] = '{$a[name]} ({$a[value]}) figura como juez responsable.';
$lang['Fix_HDR_RESP_IMPLICIT'] = 'En los oficiales de la competición, dé al presidente del jurado la función « {$a[f_chair]} ».';
$lang['Title_HDR_JUDGE_LICENCE'] = 'Juez sin número de licencia válido';
$lang['Detail_HDR_JUDGE_LICENCE'] = '{$a[name]}: « {$a[value]} »';
$lang['Fix_HDR_JUDGE_LICENCE'] = 'En los oficiales de la competición, introduzca el número de licencia del juez (7 cifras y una letra).';
$lang['Title_HDR_JUDGE_UNKNOWN'] = 'Licencia de juez ausente del archivo de licencias';
$lang['Detail_HDR_JUDGE_UNKNOWN'] = '{$a[name]}: « {$a[value]} »';
$lang['Fix_HDR_JUDGE_UNKNOWN'] = 'Compruebe el número en los oficiales de la competición. Si es correcto, actualice el archivo de licencias (Participantes, sincronización de deportistas).';

// Competition settings
$lang['Title_DISCIPLINE'] = 'Disciplina ausente o desconocida';
$lang['Detail_DISCIPLINE'] = '{$a[column]}: « {$a[value]} » (categoría de competición {$a[category]}).';
$lang['Fix_DISCIPLINE'] = 'La exportación de ianseo no conoce la disciplina de este tipo de competición: el archivo no puede enviarse tal cual. Compruebe el tipo de competición (reglamento francés) en los detalles de la competición.';
$lang['Title_LEVEL'] = 'Nivel de competición no aceptado';
$lang['Fix_LEVEL'] = 'Elija el archivo Selectivo, Selectivo para o Campeonato de Francia.';
$lang['Title_TYPE'] = 'Tipo de campeonato no aceptado';
$lang['Fix_TYPE'] = 'Escrito por ianseo: comuníquelo al equipo de ianseo.';
$lang['Title_DATE'] = 'Fecha de la competición no válida';
$lang['Fix_DATE'] = 'Compruebe las fechas en los detalles de la competición.';
$lang['Title_DATE_FUTURE'] = 'Fecha de la competición en el futuro';
$lang['Detail_DATE_FUTURE'] = 'Fecha escrita: {$a[value]}.';
$lang['Fix_DATE_FUTURE'] = 'Los resultados se envían después de la competición: compruebe las fechas en los detalles de la competición.';
$lang['Title_VENUE'] = 'Lugar de la competición vacío';
$lang['Fix_VENUE'] = 'Rellene « {$a[f_venue]} » en los detalles de la competición: el archivo toma de ahí la ciudad.';
$lang['Title_OFFICIAL'] = 'Columna « categoría oficial » no válida';
$lang['Fix_OFFICIAL'] = 'Escrita por ianseo: comuníquelo al equipo de ianseo.';

// Archer lines
$lang['Title_LIC_FORMAT'] = 'Número de licencia no válido';
$lang['Detail_LIC_FORMAT'] = 'Licencia escrita: « {$a[value]} ».';
$lang['Fix_LIC_FORMAT'] = 'Federado en la FFTA: corrija el número de licencia (7 cifras y una letra) en la lista de participantes. Arquero extranjero: debe salir con 999999, lo que ianseo hace cuando su tabla de referencia es su propio país y no FRA (añádalo desde la lista de su país, o corríjalo en la lista de discrepancias de la exportación FFTA).';
$lang['Title_NAME_EMPTY'] = 'Apellido o nombre vacío';
$lang['Fix_NAME_EMPTY'] = 'Rellene el apellido y el nombre del arquero en la lista de participantes.';
$lang['Title_CATEGORY'] = 'Categoría de edad no aceptada';
$lang['Fix_CATEGORY'] = 'La FFTA conoce U11, U13, U15, U18, U21, S1, S2 y S3: corrija la categoría de edad del arquero en la lista de participantes.';
$lang['Title_CLASS'] = 'Categoría de ascenso no aceptada';
$lang['Fix_CLASS'] = 'Corrija la clase de tiro del arquero en la lista de participantes.';
$lang['Title_SEX'] = 'Sexo no aceptado';
$lang['Fix_SEX'] = 'Corrija el sexo del arquero en la lista de participantes.';
$lang['Title_WEAPON'] = 'Arco no aceptado';
$lang['Fix_WEAPON'] = 'La FFTA conoce CL, CO, AD, AC, TL y BB: compruebe las divisiones de la competición y la del arquero.';
$lang['Title_CLUB_NAME'] = 'Nombre del club vacío';
$lang['Fix_CLUB_NAME'] = 'Dé su nombre al club en los clubes / países de la competición.';
$lang['Title_CLUB_CODE'] = 'Número de afiliación del club no válido';
$lang['Fix_CLUB_CODE'] = 'El código del club debe ser su número de afiliación de 7 cifras: corríjalo en los clubes / países de la competición, o asocie el arquero a su club desde el archivo de licencias.';
$lang['Title_SCORE_FORMAT'] = 'Puntuación no válida';
$lang['Fix_SCORE_FORMAT'] = 'Compruebe las puntuaciones del arquero en la introducción de puntuaciones.';
$lang['Title_SCORE_SUM'] = 'Total distinto de la suma de las distancias';
$lang['Detail_SCORE_SUM'] = 'Total {$a[value]}, distancias {$a[sum]}.';
$lang['Fix_SCORE_SUM'] = 'Falta una distancia o se escribió un total a mano: compruebe las puntuaciones del arquero distancia por distancia.';
$lang['Title_DISTANCE'] = 'Distancia no aceptada';
$lang['Fix_DISTANCE'] = 'La FFTA conoce de 10 a 90 m (10, 15, 18, 20, 25, 30, 40, 50, 60, 70, 90): compruebe las distancias de la categoría del arquero.';
$lang['Title_PEG'] = 'Color de piqueta desconocido';
$lang['Fix_PEG'] = 'En un recorrido, el archivo toma el color de la piqueta del nombre de la diana: nombre cada diana con el color de su piqueta (rojo, azul, blanco o rosa).';
$lang['Title_FACE'] = 'Diana no aceptada';
$lang['Fix_FACE'] = 'La FFTA conoce 40, 60, 80 y 122 cm (nada en un recorrido): compruebe las dianas de la competición y la del arquero.';
$lang['Title_RANK_ZERO'] = 'Puesto ausente';
$lang['Fix_RANK_ZERO'] = 'El puesto es la clasificación del arquero en su prueba: compruebe que sus puntuaciones están guardadas y que no queda ningún empate por resolver antes de las fases finales.';
$lang['Title_SHOT_NUMBER'] = 'Número de tirada no válido';
$lang['Fix_SHOT_NUMBER'] = 'El arquero tira más de 9 veces en esta competición: compruebe sus inscripciones en la lista de participantes.';
$lang['Title_SESSION_NUMBER'] = 'Número de sesión de más de una cifra';
$lang['Fix_SESSION_NUMBER'] = 'La FFTA espera una sola cifra: compruebe las sesiones de la competición.';
$lang['Title_DUP_FIRST_SHOT'] = 'El mismo arquero contado dos veces como primera tirada';
$lang['Detail_DUP_FIRST_SHOT'] = 'También primera tirada en la línea {$a[other]}.';
$lang['Fix_DUP_FIRST_SHOT'] = 'El arquero está inscrito dos veces con el mismo arco: compruebe sus inscripciones en la lista de participantes (una por tirada, en sesiones distintas).';
$lang['Title_OUT_OF_EVENT'] = 'Arquero en ninguna prueba individual: fuera de la clasificación oficial (puede ser normal)';
$lang['Detail_OUT_OF_EVENT'] = 'Categoría {$a[cat]}: escrito con el puesto 99999, su puntuación llega a la FFTA pero no cuenta en la clasificación.';
$lang['Fix_OUT_OF_EVENT'] = 'Normal si el arquero no debe aparecer en la clasificación pero su puntuación debe llegar a la FFTA (arquero extranjero, no clasificado…): nada que hacer. Si no, inscríbalo en la prueba individual de su categoría para que su puntuación cuente.';
$lang['Title_EXTRA_SHOT'] = 'Segunda tirada o más: fuera de la clasificación oficial (normal)';
$lang['Detail_EXTRA_SHOT'] = 'Tirada n.º {$a[value]}: escrita con el puesto 99999.';
$lang['Fix_EXTRA_SHOT'] = 'Nada que hacer: solo la primera tirada de un arquero cuenta para la clasificación oficial.';

// Matches
$lang['Title_MATCH_FORMAT'] = 'Resultado de enfrentamiento no válido';
$lang['Fix_MATCH_FORMAT'] = 'Compruebe los enfrentamientos de la prueba.';
$lang['Title_MATCH_OPPONENT'] = 'Licencia del rival no válida o rival ausente del archivo';
$lang['Detail_MATCH_OPPONENT'] = '{$a[column]}: « {$a[value]} ».';
$lang['Fix_MATCH_OPPONENT'] = 'ianseo escribe la licencia del rival tal como está introducida: un rival extranjero sale con su propio número, no 999999. Compruebe la licencia del rival; si es extranjero, nada que cambiar en la competición.';

// Archers missing from the file
$lang['Title_MISS_NO_QUAL'] = 'Arquero ausente del archivo: sin ficha de clasificación';
$lang['Fix_MISS_NO_QUAL'] = 'Abra una vez la lista de participantes: ianseo crea por sí mismo las fichas que faltan.';
$lang['Title_MISS_NO_DIVISION'] = 'Arquero ausente del archivo: división desconocida en esta competición';
$lang['Fix_MISS_NO_DIVISION'] = 'Dé al arquero una división de la competición en la lista de participantes.';
$lang['Title_MISS_NO_CLUB'] = 'Arquero ausente del archivo: sin club';
$lang['Fix_MISS_NO_CLUB'] = 'Dé su club al arquero en la lista de participantes.';
$lang['Title_MISS_NO_SESSION'] = 'Arquero ausente del archivo: sin sesión';
$lang['Fix_MISS_NO_SESSION'] = 'Coloque al arquero en una sesión (y en una diana) en la asignación de dianas.';
$lang['Title_MISS_NO_FACE'] = 'Arquero ausente del archivo: sin diana';
$lang['Fix_MISS_NO_FACE'] = 'Dé una diana al arquero en la lista de participantes.';
$lang['Title_MISS_NO_DISTANCE'] = 'Arquero ausente del archivo: sin distancia para su categoría';
$lang['Detail_MISS_NO_DISTANCE'] = 'Categoría {$a[cat]}.';
$lang['Fix_MISS_NO_DISTANCE'] = 'Añada las distancias de esta división y clase en la gestión de distancias.';
$lang['Title_MISS_DUP_SESSION'] = 'Arquero ausente del archivo: la misma licencia dos veces en una sesión';
$lang['Detail_MISS_DUP_SESSION'] = 'Licencia « {$a[value]} », sesión {$a[session]}: solo se escribe uno de los dos.';
$lang['Fix_MISS_DUP_SESSION'] = 'Borre la inscripción duplicada, o dé a cada arquero su propio número de licencia (dos arqueros sin licencia en una misma sesión también cuentan como duplicado).';
$lang['Title_MISS_DISCOVERY'] = 'Arqueros de iniciación: no enviados (normal)';
$lang['Fix_MISS_DISCOVERY'] = 'Nada que hacer: las categorías de iniciación no tienen clasificación federal.';
$lang['Title_MISS_NO_SCORE'] = 'Arqueros sin ninguna puntuación: no enviados';
$lang['Fix_MISS_NO_SCORE'] = 'Nada que hacer para un arquero que no tiró. Si tiró, introduzca sus puntuaciones.';
$lang['Title_MISS_OTHER'] = 'Arquero ausente del archivo, causa no encontrada';
$lang['Fix_MISS_OTHER'] = 'Compruebe la inscripción del arquero en la lista de participantes (división, clase, club, diana, sesión).';

// Licence file
$lang['Title_LUF_MISSING'] = 'Ningún archivo de licencias francés en ianseo: licencias no comprobadas';
$lang['Fix_LUF_MISSING'] = 'Cargue el archivo de licencias (Participantes, sincronización de deportistas) y vuelva a comprobar.';
$lang['Title_LUF_OLD'] = 'Archivo de licencias antiguo';
$lang['Detail_LUF_OLD'] = 'Última carga: {$a[value]}.';
$lang['Fix_LUF_OLD'] = 'Vuelva a cargar el archivo de licencias (Participantes, sincronización de deportistas): las licencias tomadas desde entonces se ven como desconocidas.';
$lang['Title_LUE_FOREIGN_AS_FRA'] = 'Arquero extranjero escrito con su propio número de licencia';
$lang['Detail_LUE_FOREIGN_AS_FRA'] = 'Licencia « {$a[value]} » encontrada en la lista {$a[ioc]}, pero la tabla de referencia del arquero es FRA.';
$lang['Fix_LUE_FOREIGN_AS_FRA'] = 'Un arquero extranjero debe salir con 999999: dele su país como tabla de referencia (añádalo de nuevo desde la lista de su país).';
$lang['Title_LUE_UNKNOWN'] = 'Licencia ausente del archivo de licencias';
$lang['Detail_LUE_UNKNOWN'] = 'Licencia « {$a[value]} ».';
$lang['Fix_LUE_UNKNOWN'] = 'Compruebe el número (¿error de tecleo?). Si el arquero acaba de sacar su licencia, actualice el archivo de licencias. Un arquero extranjero debe tener su país como tabla de referencia, para salir con 999999.';
$lang['Title_LUE_FRENCH_AS_FOREIGN'] = 'Federado en la FFTA escrito como extranjero (999999): su resultado se pierde';
$lang['Detail_LUE_FRENCH_AS_FOREIGN'] = 'Licencia encontrada en el archivo de licencias francés, pero la tabla de referencia del arquero es « {$a[ioc]} ».';
$lang['Fix_LUE_FRENCH_AS_FOREIGN'] = 'Dé al arquero la tabla de referencia FRA: la página de la exportación FFTA lista estos arqueros y los cambia.';
$lang['Title_LUE_FOREIGN'] = 'Arqueros extranjeros: escritos con 999999';
$lang['Detail_LUE_FOREIGN'] = 'Número propio « {$a[value]} » ({$a[ioc]}).';
$lang['Fix_LUE_FOREIGN'] = 'Nada que hacer: la FFTA espera 999999 para todo arquero que no tenga licencia en Francia.';
$lang['Title_LUE_STATUS'] = 'Licencia que no permite competir';
$lang['Detail_LUE_STATUS'] = 'Estado en el archivo de licencias: {$a[status]}.';
$lang['Fix_LUE_STATUS'] = 'Compruebe la licencia del arquero con su club: una licencia que no permite competir es rechazada.';
$lang['Title_LUE_SEX'] = 'Sexo distinto del archivo de licencias';
$lang['Detail_LUE_SEX'] = 'TXT: {$a[value]}, archivo de licencias: {$a[file]}.';
$lang['Fix_LUE_SEX'] = 'Corrija el sexo del arquero (y por tanto su categoría) en la lista de participantes.';
$lang['Title_LUE_NO_BIRTH'] = 'Sin fecha de nacimiento en el archivo de licencias: categoría no comprobada';
$lang['Fix_LUE_NO_BIRTH'] = 'Nada que hacer en la competición; compruebe la categoría a mano.';
$lang['Title_LUE_CLUB'] = 'Club distinto del archivo de licencias';
$lang['Detail_LUE_CLUB'] = 'TXT: {$a[value]}, archivo de licencias: {$a[file]} {$a[club]}.';
$lang['Fix_LUE_CLUB'] = 'Compruebe el club del arquero en la lista de participantes: cambio de club durante la temporada, o arquero inscrito en otro club.';
$lang['Title_LUE_NAME'] = 'Nombre distinto del archivo de licencias';
$lang['Detail_LUE_NAME'] = 'TXT: {$a[value]}, archivo de licencias: {$a[file]}.';
$lang['Fix_LUE_NAME'] = 'Compruebe el nombre y el número de licencia del arquero en la lista de participantes.';
$lang['Title_CAT_AGE'] = 'Categoría de edad que no corresponde al año de nacimiento';
$lang['Detail_CAT_AGE'] = 'Inscrito {$a[cat]}, nacido en {$a[year]}: {$a[expected]} esperado.';
$lang['Fix_CAT_AGE'] = 'Corrija la categoría de edad del arquero en la lista de participantes. La extranet rechaza la línea: « La catégorie d\'âge ne correspond pas à celle de la licence ».';
$lang['Title_CAT_ABOVE_AGE'] = 'Categoría de edad superior al año de nacimiento: correcta solo con un ascenso anual';
$lang['Detail_CAT_ABOVE_AGE'] = 'Inscrito {$a[cat]}, nacido en {$a[year]}: {$a[expected]} por la edad.';
$lang['Fix_CAT_ABOVE_AGE'] = 'Correcto si la FFTA registró un ascenso del arquero para toda la temporada (ianseo no puede verlo). Si no, dele su categoría de edad, y la superior como clase de tiro.';
$lang['Title_CAT_SURCLASS'] = 'Ascenso puntual: rechazado si el arquero tiene un ascenso anual';
$lang['Detail_CAT_SURCLASS'] = 'Categoría {$a[cat]}, tira en {$a[class]}. En caso de rechazo, la extranet muestra: « La catégorie d\'âge ne correspond pas à celle de la licence, Fichier = {$a[cat]} / {$a[class]}, Base = {$a[class]} ».';
$lang['Fix_CAT_SURCLASS'] = 'Pregunte al arquero o a su club. Ascenso para toda la temporada (registrado en la FFTA): inscriba la categoría superior como categoría de edad. Ascenso solo para esta competición: nada que hacer.';
