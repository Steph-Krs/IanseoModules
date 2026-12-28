<?php
/**
 * Spanish texts of the assistants' service (mcp/) — AUTH module, section "mcp". Same format as the
 * core's Common/Languages/<code>/<Module>.php: a $lang array, {$a} (or {$a[name]}) replaced by the
 * argument of mcp_t().
 */

/* Protocol */
$lang['ServerTitle'] = 'Competiciones de tiro con arco';
$lang['Tool_find_competitions'] = 'Buscar una competición';
$lang['Tool_get_competition'] = 'Una competición en detalle';
$lang['Tool_my_registrations'] = 'Mis inscripciones';
$lang['Tool_my_results'] = 'Mis tiradas';
$lang['Tool_my_progress'] = 'Mis récords, distinciones y objetivos';
$lang['Tool_check_minimum'] = 'Mi puntuación mínima para una competición';
$lang['Tool_list_my_competitions'] = 'Las competiciones de mi estructura';
$lang['Tool_competition_overview'] = 'Una competición en cifras';
$lang['Tool_competition_checks'] = 'Puntos a verificar';
$lang['Tool_competition_payments'] = 'Pagos por club';
$lang['Tool_season_statistics'] = 'Estadísticas de una temporada';
$lang['Tool_satisfaction_survey'] = 'Encuesta de satisfacción';
$lang['Tool_competition_results'] = 'Resultados publicados';

/* Refusals given to the assistant */
$lang['NoSuchCompetition'] = 'Esta competición no existe o no está abierta para usted.';
$lang['NoSuchEvent'] = 'Esta prueba no existe en la competición.';
$lang['BadArgument'] = 'Valor no reconocido: {$a}.';
$lang['OpenPaymentsOnce'] = 'Abra una vez la página Pagos de esta competición en el sitio y vuelva a preguntar.';
$lang['ResultsClosed'] = 'Los resultados no están abiertos a los asistentes en este servidor.';
$lang['ResultsNotPublic'] = 'Los resultados de esta competición aún no están abiertos: debe haber terminado y estar publicada en el sitio y en ianseo.net.';
$lang['NotReady'] = 'El servidor no está listo para responder a los asistentes. Su administrador debe terminar la instalación.';
$lang['TooManyToday'] = 'Demasiadas solicitudes hoy con esta conexión. Volverá a funcionar mañana.';
$lang['TooManyAtOnce'] = 'Demasiadas solicitudes a la vez. Vuelva a preguntar en un momento.';
$lang['SleepAway'] = 'Esta conexión está en reposo: hace mucho que la persona no inicia sesión. Inicie sesión una vez en {$a} y vuelva a preguntar.';
$lang['SleepTerms'] = 'Las condiciones de uso han cambiado: acéptelas en {$a} y vuelva a preguntar.';
$lang['SleepView'] = 'La cuenta ya no tiene la estructura para la que se creó esta conexión. Vuelva a iniciar sesión en {$a}.';
$lang['SleepPassword'] = 'Primero hay que cambiar la contraseña de la cuenta en {$a}.';

/* What a connection reads */
$lang['ReadCalendar'] = 'el calendario de competiciones';
$lang['ReadMyRegs'] = 'sus inscripciones y listas de espera';
$lang['ReadMyScores'] = 'sus puntuaciones, distinciones y objetivos';
$lang['ReadFigures'] = 'las cifras de las competiciones de {$a}: inscritos, plazas, puntos a verificar, pagos por club, medias de la encuesta';
$lang['ReadResults'] = 'los resultados de las competiciones terminadas y publicadas';
$lang['ReadNoNames'] = 'nunca las licencias, fechas de nacimiento, datos de contacto ni pagos individuales de los arqueros';

/* Page of the connections */
$lang['PgTitle'] = 'Asistentes conectados';
$lang['PgIntro_arch'] = 'Conecte un asistente para preguntarle sobre las competiciones, sus inscripciones y sus puntuaciones. Solo puede leer: para inscribirse, cancelar o pagar, le da el enlace de la página. Lee:';
$lang['PgIntro_org'] = 'Conecte un asistente para pedirle las cifras de sus competiciones: ocupación, puntos a verificar, pagos por club, balance de la temporada. Solo puede leer. Lee:';
$lang['PgCompanies'] = 'Lo que lee va a la empresa que gestiona el asistente, posiblemente fuera de Europa, según la configuración de su cuenta en ella.';
$lang['PgAccepted'] = 'Asistentes aceptados por este servidor: {$a}.';
$lang['PgPrepare'] = 'Preparar una conexión';
$lang['PgReady'] = 'Su dirección, válida {$a} min';
$lang['PgAddress'] = 'Dirección que pegar en el asistente';
$lang['PgCopy'] = 'Copiar';
$lang['PgCopied'] = 'Copiado';
$lang['PgStep1'] = 'Copie esta dirección. Es solo suya: no se la dé a nadie y no use nunca una que haya recibido.';
$lang['PgStep2'] = 'En los ajustes del asistente, añada un conector personalizado y pegue la dirección.';
$lang['PgStep3'] = 'Se abre una página de este sitio: compruébela y autorice.';
$lang['PgAgain'] = 'Volver a iniciar sesión';
$lang['PgList'] = 'Conexiones en uso';
$lang['PgSince'] = 'Del {$a[from]} al {$a[to]}.';
$lang['PgLast'] = 'Última lectura {$a[when]}, {$a[n]} en total.';
$lang['PgNever'] = 'Nada leído todavía.';
$lang['PgCut'] = 'Desconectar';
$lang['PgCutDone'] = 'Desconectado: el asistente ya no puede leer nada.';
$lang['PgNone'] = 'Ninguna conexión.';
$lang['WhyClosed'] = 'El administrador de este servidor no ha abierto los asistentes.';
$lang['WhyMinor'] = 'Solo las personas mayores de edad pueden conectar un asistente.';
$lang['WhyFresh'] = 'Por seguridad, vuelva a iniciar sesión primero: una conexión solo se prepara en el cuarto de hora siguiente al inicio de sesión.';
$lang['WhyMfa'] = 'Su inicio de sesión no usó un segundo factor. Active la autenticación en dos pasos de su cuenta y vuelva a iniciar sesión.';
$lang['WhyMax'] = 'Ya tiene {$a} conexiones. Desconecte una primero.';
$lang['WhyAdminView'] = 'Elija una de sus estructuras en la barra superior: la vista de administrador nunca se abre a un asistente.';
$lang['WhyObserve'] = 'No disponible aquí.';
$lang['NoteJoined'] = '{$a[who]} se conectó a su cuenta el {$a[when]}. Si no fue usted, desconéctelo y cambie su contraseña.';
$lang['NoteReuse'] = 'La conexión de {$a[who]} se cortó: una de sus claves se había usado dos veces. Conéctelo de nuevo si lo necesita y cambie su contraseña en caso de duda.';

/* Agreement */
$lang['AzTitle'] = '¿Permitir que {$a} lea?';
$lang['AzAccount'] = 'Cuenta: {$a}';
$lang['AzReads'] = 'Este asistente podrá leer:';
$lang['AzNever'] = 'No puede modificar nada: ni inscripción, ni cancelación, ni pago.';
$lang['AzBack'] = 'Volverá a {$a[host]}. La conexión dura {$a[days]} días como máximo; puede cortarla en cualquier momento en este sitio.';
$lang['AzPromise'] = 'No daré a este asistente datos personales de otras personas (listas de arqueros, fechas de nacimiento, datos de contacto).';
$lang['AzPromiseNeeded'] = 'Marque la casilla para continuar.';
$lang['AzYes'] = 'Autorizar';
$lang['AzNo'] = 'Rechazar';
$lang['AzNotPreparedT'] = 'Nada que autorizar';
$lang['AzNotPrepared'] = '{$a} pide leer datos de este sitio, pero usted no ha preparado esta conexión con esta cuenta. Si alguien le envió un enlace, cierre esta página.';
$lang['AzOtherView'] = 'Preparó esta conexión para {$a}, y el sitio muestra ahora otra estructura. Vuelva a ella o prepare de nuevo la conexión.';
$lang['AzHowTo'] = 'Para conectar un asistente: inicie sesión en este sitio, abra Asistentes conectados, prepare una conexión y pegue su dirección en el asistente en un cuarto de hora.';
$lang['AzUnknownT'] = 'Asistente no aceptado';
$lang['AzUnknown'] = 'Este servidor solo acepta los asistentes de su lista. El administrador puede ver cuál fue rechazado.';
$lang['AzExpiredT'] = 'Solicitud demasiado antigua';
$lang['AzExpired'] = 'Esta solicitud ya no es válida. Empiece de nuevo desde el asistente.';
$lang['AzClosedT'] = 'Servicio cerrado';
$lang['AzClosed'] = 'Este servidor no acepta ningún asistente, o no en esta dirección.';

/* Health bulletin */
$lang['ThemeNight'] = 'Mantenimiento nocturno';
$lang['ThemeBackups'] = 'Copias de seguridad';
$lang['ThemeLicences'] = 'Fichero de licencias';
$lang['ThemeRoom'] = 'Espacio en disco';
$lang['ThemeSite'] = 'Controles del servidor';
$lang['Colour_green'] = 'todo bien';
$lang['Colour_orange'] = 'a revisar';
$lang['Colour_red'] = 'actuar ahora';

/* Administration */
$lang['AdTitle'] = 'Asistentes';
$lang['AdIntro'] = 'Permite a las personas de este servidor conectar el asistente que usan (Claude, ChatGPT…) para leer algunos datos. Solo lectura, nunca la vista de administrador. Cerrado por defecto.';
$lang['AdOn'] = 'Servicio abierto';
$lang['AdOnHelp'] = 'Cerrarlo desconecta de inmediato todos los asistentes.';
$lang['AdHost'] = 'Dirección del sitio:';
$lang['AdHostHelp'] = 'Solo el nombre, sin https://. Los asistentes solo llaman a este, por https, en el puerto habitual.';
$lang['AdHostBad'] = 'La dirección del sitio falta o no es un nombre de dominio.';
$lang['AdArchers'] = 'Abierto a los arqueros';
$lang['AdArchersHelp'] = 'Solo sus propios datos: inscripciones, puntuaciones, objetivos y el calendario.';
$lang['AdOrganisers'] = 'Abierto a los organizadores';
$lang['AdOrganisersHelp'] = 'Cifras de las competiciones que ve su estructura. Ni nombres, ni licencias, ni fechas de nacimiento.';
$lang['AdMfa'] = 'Exigir un segundo factor a los organizadores';
$lang['AdMfaHelp'] = 'Deben haber iniciado sesión con un segundo factor para preparar una conexión. Recomendado.';
$lang['AdResults'] = 'Resultados ya públicos';
$lang['AdResultsHelp'] = 'Para los organizadores: clasificaciones con nombres, solo de las competiciones terminadas y publicadas. Iniciales para los menores y los arqueros de edad desconocida.';
$lang['AdSaved'] = 'Configuración guardada.';
$lang['AdWriteErr'] = 'No se pudo escribir la configuración en {$a}.';
$lang['AdAllCut'] = 'Se han desconectado todos los asistentes.';
$lang['AdHealth'] = 'El estado del servidor en su teléfono';
$lang['AdHealthIntro'] = 'Un color por tema, para un widget: noches, copias de seguridad, archivo de licencias, espacio en disco y controles del servidor. Ni número, ni versión, ni fallo, ni ruta: los detalles quedan en la página Estado del servidor. Los arqueros y los organizadores pueden seguir cerrados.';
$lang['AdKeyMake'] = 'Crear la clave del widget';
$lang['AdKeyRenew'] = 'Crear una clave nueva (la anterior deja de funcionar)';
$lang['AdKeyNew'] = 'Dirección para el widget y cabecera que debe enviar. La clave solo se muestra una vez: cópiela ahora.';
$lang['AdKeyUrl'] = 'Solo si el widget no acepta más que una dirección: la clave queda entonces escrita en los registros del servidor.';
$lang['AdKeyOn'] = 'Clave en uso del {$a[from]} al {$a[to]}, última lectura: {$a[last]}.';
$lang['AdKeyWord'] = 'Widget';
$lang['AdList'] = 'Todas las conexiones';
$lang['AdWho'] = 'Cuenta';
$lang['AdAssistant'] = 'Asistente';
$lang['AdSince'] = 'Desde';
$lang['AdLast'] = 'Última lectura';
$lang['AdReads'] = 'Lecturas (90 días)';
$lang['AdCutAll'] = 'Desconectar todo';
$lang['AdUnknown'] = 'Último asistente rechazado, fuera de la lista del módulo: {$a}';
$lang['AdWaiting'] = 'Aún no abiertos, por falta de datos para comprobarlos: {$a}. Se abrirán solos tras una noche en la que los haya.';

/* State of the service */
$lang['StTitle'] = 'Asistentes';
$lang['StOk'] = 'Abiertos y en orden.';
$lang['StNotMaria'] = 'La base de datos es MySQL: los asistentes de arqueros y organizadores necesitan MariaDB. Permanecen cerrados.';
$lang['StAccounts'] = 'Faltan las cuentas de base de datos de solo lectura. Mientras tanto, los asistentes de arqueros y organizadores no responden nada. En el servidor:';
$lang['StRights'] = 'Una cuenta de base de datos de los asistentes puede leer o escribir más de lo previsto. En el servidor:';
$lang['StNeverChecked'] = 'Las respuestas de las herramientas aún no se han comprobado con esta versión del módulo: siguen cerradas. En el servidor:';
$lang['StClosed'] = 'Cerradas por la comprobación nocturna, porque la respuesta sería incompleta: {$a}. En el servidor:';
$lang['StAddresses'] = 'Las direcciones de los asistentes no responden en {$a}. En el sitio https de Apache, después del bloque de mantenimiento:';
$lang['StNoToken'] = 'El servidor web no transmite la clave de los asistentes a PHP. En el sitio de Apache:';
$lang['StUnreachable'] = 'El servidor no pudo llamarse a sí mismo en {$a}: no se comprobaron las direcciones de los asistentes.';

/* Privacy page */
$lang['PvTitle'] = 'Asistentes conectados';
$lang['PvText'] = 'Puede permitir que un asistente que usted usa (gestionado por otra empresa, posiblemente fuera de Europa) lea algunos de sus datos en este sitio. No se transmite nada sin su acuerdo, dado en este sitio para un asistente, por 180 días como máximo. El asistente de un arquero lee el calendario y sus propias inscripciones, puntuaciones, distinciones y objetivos. El de un organizador lee cifras sin nombres y resultados ya públicos. Lo que el asistente haga con ello depende de esa empresa y de su configuración en ella.' . "\n" . 'Este sitio conserva 90 días la fecha de cada lectura, el tipo de pregunta y la competición; nunca la pregunta ni la respuesta. Puede ver y cortar sus conexiones en cualquier momento en la página Asistentes conectados.';
