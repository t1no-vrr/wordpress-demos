<?php
/** Demo content of the workshop "Стільниця". The workshop, cities of the clients and terms are invented; the pictures are own 3D renders. */
require_once __DIR__ . '/helpers.php';
demo_clean();
update_option( 'two_lang', array( 'default' => 'uk', 'second' => 'en' ) );

$rows = array(
	array( 'k1', 'zelena-z-ostrovom', 'Зелена кухня з островом', 'Green kitchen with an island',
		array( 'Кропивницький', 'В один ряд, з островом', 'Фарбований МДФ і шпон дуба', 'Кварц', 'Blum, латунні ручки', '3,4', '31' ), array( 'Kropyvnytskyi', 'One row with an island', 'Painted MDF and oak veneer', 'Quartz', 'Blum, brass handles' ),
		'Господарі часто готують удвох, тому острів зробили робочим: із боку плити ящики для посуду, з боку їдальні місце для двох стільців. Верхніх шаф немає, посуд стоїть на дубових полицях, а запаси сховані у двох високих шафах.',
		'The owners often cook together, so the island is a working one: drawers for dishes on the hob side and room for two stools on the dining side. There are no wall units: dishes stand on oak shelves, and supplies are hidden in two tall cupboards.' ),
	array( 'k5', 'syna-z-marmurom', 'Синя кухня зі стіною під мармур', 'Blue kitchen with a marble-look wall',
		array( 'Одеса', 'В один ряд, з островом', 'Фарбований МДФ, рамкові', 'Кварц', 'Blum, латунні ручки', '4,8', '38' ), array( 'Odesa', 'One row with an island', 'Painted MDF, framed', 'Quartz', 'Blum, brass handles' ),
		'Стільницю підняли на стіну одним листом: немає шва, у який потрапляє вода. Витяжку закрили коробом у колір фасадів.',
		'The worktop goes up the wall in one sheet, so there is no joint for water to get into. The hood is hidden in a box of the same colour as the fronts.' ),
	array( 'k3', 'horikh-i-chorne', 'Горіх і чорний камінь', 'Walnut and black stone',
		array( 'Київ', 'В один ряд', 'Шпон горіха і МДФ у плівці', 'Кварц', 'Blum, без ручок', '4,0', '29' ), array( 'Kyiv', 'One row', 'Walnut veneer and MDF in film', 'Quartz', 'Blum, no handles' ),
		'Кухня в студії, її видно з дивана. Холодильник і посудомийка сховані за фасадами, а дверцята відчиняються від натискання.',
		'This kitchen is in a studio and is seen from the sofa. The fridge and the dishwasher are behind the fronts, and the doors open with a push.' ),
	array( 'k2', 'bila-z-synoiu-plytkoiu', 'Біла кухня із синьою плиткою', 'White kitchen with blue tiles',
		array( 'Полтава', 'В один ряд', 'Фарбований МДФ, рамкові', 'Масив дуба', 'Hettich, сталеві ручки', '3,9', '27' ), array( 'Poltava', 'One row', 'Painted MDF, framed', 'Solid oak', 'Hettich, steel handles' ),
		'Плитка залишилася від попередньої кухні, тож розміри шаф підганяли під неї. Дубову стільницю вкрили олією: подряпину можна зашліфувати вдома.',
		'The tiles stayed from the previous kitchen, so the units were sized to fit them. The oak worktop is oiled: a scratch can be sanded out at home.' ),
	array( 'k6', 'hrafit-i-dub', 'Графіт і світлий дуб', 'Graphite and light oak',
		array( 'Черкаси', 'В один ряд, з високими шафами', 'МДФ у плівці та шпон дуба', 'Ламінат', 'Hettich, без ручок', '4,2', '24' ), array( 'Cherkasy', 'One row with tall units', 'MDF in film and oak veneer', 'Laminate', 'Hettich, no handles' ),
		'Духовку й мікрохвильову підняли на рівень рук, щоб не нахилятися з гарячим деком. Під верхніми шафами суцільна смуга світла.',
		'The oven and the microwave are at hand level, so there is no bending with a hot tray. An unbroken strip of light runs under the wall units.' ),
	array( 'k4', 'hirchychna-dlia-simi', 'Гірчична кухня для сім’ї', 'Mustard kitchen for a family',
		array( 'Кропивницький', 'В один ряд, з островом', 'Фарбований МДФ і фанера', 'Масив берези', 'Hettich, чорні ручки', '3,7', '26' ), array( 'Kropyvnytskyi', 'One row with an island', 'Painted MDF and plywood', 'Solid birch', 'Hettich, black handles' ),
		'Двоє дітей снідають за островом, тому стільниця з масиву: подряпини на ній зашліфовуються. Нижні фасади з фанери: сліди від іграшкових машинок на ній майже не видно.',
		'Two children have breakfast at the island, so the worktop is solid wood: scratches can be sanded out. The lower fronts are plywood: marks from toy cars hardly show on it.' ),
);
foreach ( $rows as $i => $r ) {
	$meta = array();
	foreach ( array_keys( kw_fields() ) as $n => $k ) {
		$meta[ '_kw_' . $k ] = $r[4][ $n ];
		if ( isset( $r[5][ $n ] ) ) {
			$meta[ '_kw_' . $k . '_en' ] = $r[5][ $n ];
		}
	}
	$id = demo_post( 'kitchen', $r[1], array( $r[2], '<p>' . $r[6] . '</p>', '', $r[2] . ', ' . $r[4][0] . '. ' . $r[4][2] . ', стільниця: ' . mb_strtolower( $r[4][3] ) . '.' ), array( $r[3], '<p>' . $r[7] . '</p>', '', $r[3] . ', ' . $r[5][0] . '. ' . $r[5][2] . ', worktop: ' . strtolower( $r[5][3] ) . '.' ), $meta, $i );
	set_post_thumbnail( $id, demo_image( __DIR__ . "/img/{$r[0]}.webp", $r[2] ) );
	if ( file_exists( __DIR__ . "/img/{$r[0]}d.webp" ) ) {
		update_post_meta( $id, '_kw_photos', demo_image( __DIR__ . "/img/{$r[0]}d.webp", $r[2] . ', ближче' ) );
	}
}

$home = demo_post( 'page', 'holovna', array( 'Головна', '<h2>Від заміру до першої вечері</h2><ol><li><strong>Замір, 1 день</strong>Приїздимо з лазером. Перевіряємо кути, труби й розетки.</li><li><strong>Проєкт, до 7 днів</strong>Малюємо кухню у вашій кімнаті. Правимо, доки не скажете «так».</li><li><strong>Виготовлення, 3–5 тижнів</strong>Ріжемо, фарбуємо й збираємо в майстерні. Можна приїхати подивитися.</li><li><strong>Монтаж, 1–2 дні</strong>Ставимо, підключаємо техніку, вивозимо сміття.</li></ol><h2>Що питають найчастіше</h2><details><summary>Коли платити?</summary><p>Половину після погодження проєкту, решту після монтажу. Ціна в договорі не змінюється.</p></details><details><summary>Чи можна зі своєю технікою?</summary><p>Так. Надішліть моделі до проєкту, і ми закладемо їхні розміри.</p></details><details><summary>Що з гарантією?</summary><p>Два роки на кухню та десять на петлі й напрямні. Якщо фасад просів, приїдемо й відрегулюємо.</p></details><details><summary>Чи працюєте в інших містах?</summary><p>Так, у межах 350 км від Кропивницького. Доставку рахуємо окремо й пишемо в договорі.</p></details>', '', 'Кухні на замовлення в Кропивницькому: замір, проєкт, виготовлення й монтаж. Порахуйте попередню ціну за чотири запитання.' ),
	array( 'Home', '<h2>From measuring to the first dinner</h2><ol><li><strong>Measuring, 1 day</strong>We come with a laser and check corners, pipes and sockets.</li><li><strong>Design, up to 7 days</strong>We draw the kitchen in your room and change it until you say yes.</li><li><strong>Making, 3–5 weeks</strong>We cut, paint and assemble in the workshop. You can come and look.</li><li><strong>Installation, 1–2 days</strong>We install, connect the appliances and take the rubbish away.</li></ol><h2>What people ask most</h2><details><summary>When do I pay?</summary><p>Half after the design is agreed, the rest after installation. The price in the contract does not change.</p></details><details><summary>Can I use my own appliances?</summary><p>Yes. Send the models before the design, and we will plan for their sizes.</p></details><details><summary>What about the guarantee?</summary><p>Two years for the kitchen and ten for hinges and runners. If a front has dropped, we come and adjust it.</p></details><details><summary>Do you work in other cities?</summary><p>Yes, within 350 km of Kropyvnytskyi. Delivery is counted separately and written in the contract.</p></details>', '', 'Made-to-measure kitchens in Kropyvnytskyi: measuring, design, making and installation. Get an estimate in four questions.' ) );
demo_post( 'page', 'materialy', array( 'Матеріали', '<p>Три види фасадів і три стільниці закривають майже всі кухні, які ми робимо. Зразки можна потримати в руках у салоні.</p><h2>Фасади</h2><table><tbody><tr><th>МДФ у плівці</th><td>Миється звичайним засобом. Плівка не любить пари, тому над чайником залишаємо відступ.</td></tr><tr><th>Фарбований МДФ</th><td>Будь-який колір за каталогом. Подряпину можна підфарбувати, а фасад перефарбувати.</td></tr><tr><th>Шпон дуба чи горіха</th><td>Тонкий шар справжнього дерева. На сонці за рік трохи темніє, і це нормально.</td></tr></tbody></table><h2>Стільниці</h2><table><tbody><tr><th>Ламінат</th><td>Найдоступніша. Гаряче ставимо на підставку.</td></tr><tr><th>Масив дуба</th><td>Раз на рік оновлюють олією. Сліди від ножа зашліфовуються.</td></tr><tr><th>Кварц</th><td>Не вбирає вино, каву й олію. Важить багато, тому тумби під нею посилюємо.</td></tr></tbody></table>', '', 'Чим відрізняються МДФ у плівці, фарбований МДФ і шпон, а також стільниці з ламінату, дуба та кварцу.' ),
	array( 'Materials', '<p>Three kinds of fronts and three worktops cover almost every kitchen we make. You can hold the samples in the showroom.</p><h2>Fronts</h2><table><tbody><tr><th>MDF in film</th><td>Cleans with any mild detergent. The film dislikes steam, so we leave a gap above the kettle.</td></tr><tr><th>Painted MDF</th><td>Any colour from the catalogue. A scratch can be touched up and a front repainted.</td></tr><tr><th>Oak or walnut veneer</th><td>A thin layer of real wood. It darkens a little in the sun during the first year, which is normal.</td></tr></tbody></table><h2>Worktops</h2><table><tbody><tr><th>Laminate</th><td>The most affordable. Put hot things on a stand.</td></tr><tr><th>Solid oak</th><td>Oiled once a year. Knife marks can be sanded out.</td></tr><tr><th>Quartz</th><td>Does not absorb wine, coffee or oil. It is heavy, so we strengthen the units under it.</td></tr></tbody></table>', '', 'How film, painted MDF and veneer differ, and how to choose between laminate, oak and quartz worktops.' ) );
demo_front( $home, 'Стільниця', 'Кухні на замовлення' );
