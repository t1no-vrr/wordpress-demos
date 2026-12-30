<?php
/** Demo content of the law office "Calloway Duarte". The firm and the people are invented. Texts are usual editor blocks. */
require_once __DIR__ . '/helpers.php';
demo_clean();
update_option( 'two_lang', array( 'default' => 'en', 'second' => 'es' ) );

$p  = function ( $t, $class = '' ) { return '<!-- wp:paragraph' . ( $class ? ' {"className":"' . $class . '"}' : '' ) . " -->\n<p" . ( $class ? " class=\"$class\"" : '' ) . ">$t</p>\n<!-- /wp:paragraph -->\n\n"; };
$h  = function ( $t, $id = '' ) { return "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\"" . ( $id ? " id=\"$id\"" : '' ) . ">$t</h2>\n<!-- /wp:heading -->\n\n"; };
$h1 = function ( $t ) { return "<!-- wp:heading {\"level\":1} -->\n<h1 class=\"wp-block-heading\">$t</h1>\n<!-- /wp:heading -->\n\n"; };
$h3 = function ( $t ) { return "<!-- wp:heading {\"level\":3} -->\n<h3 class=\"wp-block-heading\">$t</h3>\n<!-- /wp:heading -->\n\n"; };
$ul = function ( $items ) { return "<!-- wp:list -->\n<ul class=\"wp-block-list\">" . implode( '', array_map( function ( $i ) { return "<!-- wp:list-item -->\n<li>$i</li>\n<!-- /wp:list-item -->"; }, $items ) ) . "</ul>\n<!-- /wp:list -->\n\n"; };
$group = function ( $class, $in ) { return "<!-- wp:group {\"className\":\"$class\"} -->\n<div class=\"wp-block-group $class\">$in</div>\n<!-- /wp:group -->\n\n"; };
$cols  = function ( $a, $class = '' ) {
	$s = '<!-- wp:columns' . ( $class ? " {\"className\":\"$class\"}" : '' ) . " -->\n<div class=\"wp-block-columns" . ( $class ? " $class" : '' ) . '">';
	foreach ( $a as $c ) { $s .= "<!-- wp:column -->\n<div class=\"wp-block-column\">$c</div>\n<!-- /wp:column -->"; }
	return $s . "</div>\n<!-- /wp:columns -->\n\n";
};
$table = function ( $head, $rows ) {
	$tr = function ( $r, $t ) { return '<tr>' . implode( '', array_map( function ( $c ) use ( $t ) { return "<$t>$c</$t>"; }, $r ) ) . '</tr>'; };
	return "<!-- wp:table {\"hasFixedLayout\":false} -->\n<figure class=\"wp-block-table\"><table><thead>" . $tr( $head, 'th' ) . '</thead><tbody>' . implode( '', array_map( function ( $r ) use ( $tr ) { return $tr( $r, 'td' ); }, $rows ) ) . "</tbody></table></figure>\n<!-- /wp:table -->\n\n";
};
$faq = function ( $list ) use ( $p ) {
	$s = '';
	foreach ( $list as $q => $a ) { $s .= "<!-- wp:details -->\n<details class=\"wp-block-details\"><summary>$q</summary>" . trim( $p( $a ) ) . "</details>\n<!-- /wp:details -->\n\n"; }
	return $s;
};
$form = "<!-- wp:shortcode -->\n[question_form]\n<!-- /wp:shortcode -->";

$home = demo_post( 'page', 'home', array( 'Home',
	$group( 'pad', $h1( 'What do you need a lawyer for?' ) . $p( 'Pick the line that sounds like yours.' ) . $ul( array(
		'<a href="/services/#home">My landlord is keeping the deposit</a>',
		'<a href="/services/#work">I was not paid for the hours I worked</a>',
		'<a href="/services/#business">I am opening a business with a partner</a>',
		'<a href="/services/#family">I want to leave a will nobody argues about</a>',
		'<a href="/contact/">It is something else</a>',
	) ) )
	. $h( 'How it goes' )
	. $cols( array(
		$h3( 'First, a short call' ) . $p( 'Twenty minutes, free. You say what happened, we say whether a lawyer is worth it. Sometimes a letter you write yourself is enough, and we tell you what to put in it.' ),
		$h3( 'Then a price in writing' ) . $p( 'Before we start, you get one page: what we will do, by when and for how much. If the work turns out bigger, we ask first.' ),
	) )
	. $h( 'In English or in Spanish' )
	. $p( 'Both lawyers work in both languages. Your contract, letters and court papers are explained in the one you think in.' )
	. $p( '<a href="/lawyers/">Meet the lawyers</a>' ),
	'', 'A small law office for rent, work, small business and wills. A free 20-minute call, a price in writing, in English and Spanish.' ),
array( 'Inicio',
	$group( 'pad', $h1( '¿Para qué necesita un abogado?' ) . $p( 'Elija la línea que más se parezca a su caso.' ) . $ul( array(
		'<a href="/services/#home">El propietario no me devuelve el depósito</a>',
		'<a href="/services/#work">No me pagaron las horas que trabajé</a>',
		'<a href="/services/#business">Voy a abrir un negocio con un socio</a>',
		'<a href="/services/#family">Quiero dejar un testamento sin disputas</a>',
		'<a href="/contact/">Es otra cosa</a>',
	) ) )
	. $h( 'Cómo trabajamos' )
	. $cols( array(
		$h3( 'Primero, una llamada corta' ) . $p( 'Veinte minutos, gratis. Usted cuenta qué pasó y nosotros le decimos si vale la pena un abogado. A veces basta una carta escrita por usted, y le explicamos qué poner en ella.' ),
		$h3( 'Después, un precio por escrito' ) . $p( 'Antes de empezar recibe una página: qué haremos, para cuándo y por cuánto. Si el trabajo resulta mayor, primero le preguntamos.' ),
	) )
	. $h( 'En español o en inglés' )
	. $p( 'Los dos abogados trabajan en ambos idiomas. Le explicamos su contrato, sus cartas y los papeles del juzgado en el idioma en que usted piensa.' )
	. $p( '<a href="/lawyers/">Conozca a los abogados</a>' ),
	'', 'Bufete pequeño para alquiler, trabajo, pequeñas empresas y testamentos. Llamada gratuita de 20 minutos y precio por escrito.' ) );

demo_post( 'page', 'services', array( 'What we do',
	$p( 'Four kinds of cases, because a small office does better work when it does not take everything.', 'lead' )
	. $h( 'Rent and housing', 'home' ) . $p( 'Deposits, repairs, rent increases, notices to leave. We read the lease, write to the landlord and go to a hearing with you if the letter does not help.' ) . $ul( array( 'Bring the lease, photos of the flat and all messages with the landlord.', 'Most deposit cases end after one letter.' ) )
	. $h( 'Work and pay', 'work' ) . $p( 'Unpaid hours, dismissal, contracts that forbid your next job. We count what you are owed and put it in a claim.' ) . $ul( array( 'Bring payslips and any record of your hours, even notes on a phone.', 'Do not sign a leaving agreement before we read it.' ) )
	. $h( 'Small business', 'business' ) . $p( 'Partner agreements, contracts with clients, renting premises. We write documents that both sides can read without a lawyer in the room.' ) . $ul( array( 'Agree on three things before the first meeting: who puts in what, who decides, and what happens if one of you leaves.' ) )
	. $h( 'Wills and family', 'family' ) . $p( 'Wills, powers of attorney, agreements about children and property. We talk to everyone who should be heard and write down what was agreed.' ) . $ul( array( 'Make a list of what you own and whom you want to protect. The rest is our job.' ) )
	. $p( '<a href="/contact/">Ask about your case</a>' ),
	'', 'Rent and housing, work and pay, small business, wills and family: what we do and what to bring to the first meeting.' ),
array( 'Qué hacemos',
	$p( 'Cuatro tipos de casos, porque un bufete pequeño trabaja mejor cuando no lo acepta todo.', 'lead' )
	. $h( 'Alquiler y vivienda', 'home' ) . $p( 'Depósitos, reparaciones, subidas de alquiler, avisos de desalojo. Leemos el contrato, escribimos al propietario y vamos con usted a la audiencia si la carta no basta.' ) . $ul( array( 'Traiga el contrato, fotos de la vivienda y todos los mensajes con el propietario.', 'La mayoría de los casos de depósito terminan después de una carta.' ) )
	. $h( 'Trabajo y salario', 'work' ) . $p( 'Horas sin pagar, despidos, contratos que le prohíben su próximo empleo. Calculamos lo que le deben y lo reclamamos.' ) . $ul( array( 'Traiga sus recibos de pago y cualquier registro de sus horas, aunque sean notas en el teléfono.', 'No firme un acuerdo de salida antes de que lo leamos.' ) )
	. $h( 'Pequeña empresa', 'business' ) . $p( 'Acuerdos entre socios, contratos con clientes, alquiler de locales. Escribimos documentos que ambas partes entienden sin un abogado al lado.' ) . $ul( array( 'Acuerden tres cosas antes de la primera reunión: quién aporta qué, quién decide y qué pasa si uno se va.' ) )
	. $h( 'Testamentos y familia', 'family' ) . $p( 'Testamentos, poderes, acuerdos sobre hijos y bienes. Hablamos con todas las personas que deben ser escuchadas y escribimos lo acordado.' ) . $ul( array( 'Haga una lista de lo que tiene y de a quién quiere proteger. Lo demás es nuestro trabajo.' ) )
	. $p( '<a href="/contact/">Pregunte por su caso</a>' ),
	'', 'Alquiler y vivienda, trabajo y salario, pequeña empresa, testamentos y familia: qué hacemos y qué traer a la primera reunión.' ) );

demo_post( 'page', 'lawyers', array( 'Lawyers',
	$p( 'There are two of us, so you always know who has your papers.', 'lead' )
	. $cols( array(
		$h3( 'Nora Calloway' ) . $p( 'Rent, housing and work. Spent years on the tenants’ side of the table before opening the office. Will tell you on the first call if the case is not worth your money.' ) . $p( 'English, Spanish' ),
		$h3( 'Tomás Duarte' ) . $p( 'Small business, wills and family. Writes contracts of two pages where others need twelve. Grew up in a family bakery and knows how partners fall out.' ) . $p( 'Spanish, English' ),
	) )
	. $h( 'And at the front desk' ) . $p( 'Lucía answers the phone, keeps the deadlines and knows where your file is. She does not give legal advice, but she finds a time to talk faster than we do.' ),
	'', 'Nora Calloway: rent and work. Tomás Duarte: small business, wills and family. Both work in English and Spanish.' ),
array( 'Abogados',
	$p( 'Somos dos, así que siempre sabrá quién tiene sus papeles.', 'lead' )
	. $cols( array(
		$h3( 'Nora Calloway' ) . $p( 'Alquiler, vivienda y trabajo. Pasó años del lado de los inquilinos antes de abrir el bufete. En la primera llamada le dirá si el caso no vale su dinero.' ) . $p( 'Inglés, español' ),
		$h3( 'Tomás Duarte' ) . $p( 'Pequeña empresa, testamentos y familia. Escribe contratos de dos páginas donde otros necesitan doce. Creció en una panadería familiar y sabe cómo se pelean los socios.' ) . $p( 'Español, inglés' ),
	) )
	. $h( 'Y en la recepción' ) . $p( 'Lucía contesta el teléfono, vigila los plazos y sabe dónde está su expediente. No da consejos legales, pero encuentra una hora para hablar más rápido que nosotros.' ),
	'', 'Nora Calloway: alquiler y trabajo. Tomás Duarte: pequeña empresa, testamentos y familia. Ambos trabajan en español e inglés.' ) );

demo_post( 'page', 'fees', array( 'Fees',
	$p( 'Most work has a fixed price. You see it before we start.', 'lead' )
	. $table( array( 'Work', 'What you get', 'Price' ), array(
		array( 'First call', '20 minutes, an honest view of the case', 'Free' ),
		array( 'Letter to a landlord or an employer', 'We read the papers, write and send it', '$180' ),
		array( 'Contract up to 5 pages', 'Draft, one meeting, two rounds of changes', '$420' ),
		array( 'Will for one person', 'Meeting, text, signing with witnesses', '$350' ),
		array( 'Hearing or trial', 'Preparation and the day itself', '$160 per hour, with a limit agreed in advance' ),
	) )
	. $h( 'What is not in the price' ) . $p( 'Court fees and translations by a sworn translator. We name them in the same one-page offer, so there are no surprises.' )
	. $h( 'Paying in parts' ) . $p( 'Work over $400 can be split into three equal payments, with no extra charge.' ),
	'', 'Fixed prices: letters from $180, contracts from $420, wills from $350. The first 20-minute call is free.' ),
array( 'Honorarios',
	$p( 'La mayoría de los trabajos tiene un precio fijo. Usted lo ve antes de empezar.', 'lead' )
	. $table( array( 'Trabajo', 'Qué incluye', 'Precio' ), array(
		array( 'Primera llamada', '20 minutos, una opinión honesta del caso', 'Gratis' ),
		array( 'Carta al propietario o al empleador', 'Leemos los papeles, la escribimos y la enviamos', '$180' ),
		array( 'Contrato de hasta 5 páginas', 'Borrador, una reunión, dos rondas de cambios', '$420' ),
		array( 'Testamento de una persona', 'Reunión, texto y firma con testigos', '$350' ),
		array( 'Audiencia o juicio', 'La preparación y el día mismo', '$160 por hora, con un límite acordado antes' ),
	) )
	. $h( 'Qué no incluye el precio' ) . $p( 'Las tasas del juzgado y las traducciones juradas. Aparecen en la misma oferta de una página, así que no hay sorpresas.' )
	. $h( 'Pago en partes' ) . $p( 'Los trabajos de más de $400 se pueden dividir en tres pagos iguales, sin recargo.' ),
	'', 'Precios fijos: cartas desde $180, contratos desde $420, testamentos desde $350. La primera llamada de 20 minutos es gratis.' ) );

demo_post( 'page', 'questions', array( 'Questions',
	$faq( array(
		'Do I need a lawyer at all?' => 'Not always. Tell us the story on a free call. If you can manage alone, we will say so and tell you the first step.',
		'What should I bring to the first meeting?' => 'Any paper with a date on it: contracts, letters, payslips. Photos and messages on a phone count too. Do not sort them, that is our work.',
		'How long will it take?' => 'A letter takes about three working days. A contract, one to two weeks. Nobody can promise a date for a court case, and we do not.',
		'Is what I tell you secret?' => 'Yes, what you tell your lawyer in private stays private. Please do not put sensitive details in the site form, though: write only what the case is about.',
		'Can you help if I live in another city?' => 'Often, yes. Letters, contracts and calls work from anywhere. For hearings far away we help you find a colleague nearby.',
	) ) . $p( '<a href="/contact/">Ask your own question</a>' ),
	'', 'Do I need a lawyer, what to bring, how long it takes and what stays private: short answers.' ),
array( 'Preguntas',
	$faq( array(
		'¿De verdad necesito un abogado?' => 'No siempre. Cuéntenos la historia en una llamada gratuita. Si puede resolverlo por su cuenta, se lo diremos y le explicaremos el primer paso.',
		'¿Qué traigo a la primera reunión?' => 'Cualquier papel con fecha: contratos, cartas, recibos de pago. También valen las fotos y los mensajes del teléfono. No los ordene, ese es nuestro trabajo.',
		'¿Cuánto tarda?' => 'Una carta, unos tres días hábiles. Un contrato, de una a dos semanas. Nadie puede prometer la fecha de un juicio, y nosotros no lo hacemos.',
		'¿Es secreto lo que les cuento?' => 'Sí, lo que le dice a su abogado en privado queda en privado. Aun así, no ponga detalles delicados en el formulario del sitio: escriba solo de qué trata el caso.',
		'¿Pueden ayudarme si vivo en otra ciudad?' => 'A menudo, sí. Las cartas, los contratos y las llamadas funcionan desde cualquier lugar. Para audiencias lejanas le ayudamos a encontrar un colega cercano.',
	) ) . $p( '<a href="/contact/">Haga su propia pregunta</a>' ),
	'', 'Si necesita un abogado, qué traer, cuánto tarda y qué queda en privado: respuestas breves.' ) );

demo_post( 'page', 'contact', array( 'Contact',
	$cols( array(
		$form,
		$h3( 'By phone' ) . $p( '<a href="tel:+10000000000">+1 000 000 0000</a><br>Monday to Friday, 9 am to 5 pm' ) . $h3( 'In person' ) . $p( '14 Sample Street, Floor 2<br>There is a lift. The entrance is from the yard.' ) . $h3( 'If there is a deadline' ) . $p( 'A court date or a notice with a term? Call instead of writing, and say the date first.' ),
	), 'contact' ),
	'', 'Ask a question through the form, by phone or in person. A lawyer replies within one working day.' ),
array( 'Contacto',
	$cols( array(
		$form,
		$h3( 'Por teléfono' ) . $p( '<a href="tel:+10000000000">+1 000 000 0000</a><br>De lunes a viernes, de 9 a 17 h' ) . $h3( 'En persona' ) . $p( '14 Sample Street, piso 2<br>Hay ascensor. La entrada es por el patio.' ) . $h3( 'Si hay un plazo' ) . $p( '¿Una fecha de juicio o un aviso con plazo? Llame en vez de escribir y diga primero la fecha.' ),
	), 'contact' ),
	'', 'Haga su consulta por el formulario, por teléfono o en persona. Un abogado responde en un día hábil.' ) );
demo_front( $home, 'Calloway Duarte', 'Lawyers who answer in plain words' );
