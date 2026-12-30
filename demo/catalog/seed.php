<?php
/** Demo content of the catalogue "Підйом". The company, machines and prices are invented. */
require_once __DIR__ . '/helpers.php';
demo_clean();
update_option( 'two_lang', array( 'default' => 'uk', 'second' => 'en' ) );

$types = array();
foreach ( array(
	'navantazhuvachi' => array( 'Навантажувачі', 'Forklifts' ),
	'rokly'           => array( 'Візки (рокли)', 'Pallet trucks' ),
	'shtabelery'      => array( 'Штабелери та річтраки', 'Stackers and reach trucks' ),
	'stoly'           => array( 'Гідравлічні столи', 'Lift tables' ),
) as $slug => $n ) {
	$old            = get_term_by( 'slug', $slug, 'machine_type' );
	$t              = $old ? array( 'term_id' => $old->term_id ) : wp_insert_term( $n[0], 'machine_type', array( 'slug' => $slug ) );
	$types[ $slug ] = (int) $t['term_id'];
	update_term_meta( $types[ $slug ], '_tl_name', $n[1] );
}

// slug, picture, section, title uk, title en, sku, price, old, promo, capacity, lift, forks, width, weight, warranty, engine uk, engine en, in stock, text uk, text en.
$rows = array(
	array( 'rokla-pd-25', 'pallet', 'rokly', 'Рокла ручна PD-25', 'Hand pallet truck PD-25', 'PD-25', 13900, 15600, 13400, 2500, 200, 1150, 550, 68, 12, '', '', 1, 'Для європалет на рівній підлозі. Поліуретанові колеса не лишають слідів на бетоні та плитці.', 'For Euro pallets on a level floor. Polyurethane wheels leave no marks on concrete or tiles.' ),
	array( 'rokla-pd-25l', 'pallet-long', 'rokly', 'Рокла з довгими вилами PD-25L', 'Long-fork pallet truck PD-25L', 'PD-25L', 19800, '', '', 2500, 200, 1600, 550, 84, 12, '', '', 1, 'Бере дві короткі палети за раз або довгий вантаж: профіль, труби, двері.', 'Takes two short pallets at once or a long load: profiles, pipes, doors.' ),
	array( 'rokla-pd-20w', 'pallet-scale', 'rokly', 'Рокла з вагами PD-20W', 'Pallet truck with a scale PD-20W', 'PD-20W', 41500, 44900, 39900, 2000, 200, 1150, 550, 96, 12, '', '', 1, 'Зважує просто під час перевезення з точністю до 1 кг. Акумулятора ваг вистачає приблизно на місяць роботи.', 'Weighs while you move the pallet, to the nearest 1 kg. The scale battery lasts for about a month of work.' ),
	array( 'rokla-pd-15n', 'pallet-low', 'rokly', 'Рокла низькопрофільна PD-15N', 'Low-profile pallet truck PD-15N', 'PD-15N', 22300, '', '', 1500, 165, 1100, 550, 74, 12, '', '', 0, 'Вили висотою 51 мм заходять під низькі й нестандартні палети, під які звичайна рокла не проходить.', 'Forks 51 mm high go under low and non-standard pallets that a usual truck cannot enter.' ),
	array( 'elektrorokla-pe-20', 'epallet', 'rokly', 'Рокла електрична PE-20', 'Electric pallet truck PE-20', 'PE-20', 118000, 126000, 115500, 2000, 200, 1150, 680, 240, 18, 'електричний, 24 В', 'electric, 24 V', 1, 'Їде й піднімає сама. Одного заряду вистачає на зміну, якщо перевозити до 80 палет.', 'Drives and lifts by itself. One charge lasts a shift of up to 80 pallets.' ),
	array( 'shtabeler-sh-10', 'stacker', 'shtabelery', 'Штабелер ручний SH-10', 'Manual stacker SH-10', 'SH-10', 46800, '', '', 1000, 1600, 1000, 600, 215, 12, '', '', 1, 'Піднімає палету на перший ярус стелажа або в кузов буса. Електрика не потрібна.', 'Lifts a pallet to the first tier of a rack or into a van. Needs no electricity.' ),
	array( 'shtabeler-se-15', 'stacker-e', 'shtabelery', 'Штабелер електричний SE-15', 'Electric stacker SE-15', 'SE-15', 236000, 249000, 231000, 1500, 3300, 1000, 800, 720, 18, 'електричний, 24 В', 'electric, 24 V', 1, 'Працює в проході від 2,3 м. Підходить складам із двома-трьома ярусами, де навантажувачу тісно.', 'Works in an aisle from 2.3 m. Suits warehouses with two or three tiers where a forklift has no room.' ),
	array( 'richtrak-rt-16', 'reach', 'shtabelery', 'Річтрак RT-16', 'Reach truck RT-16', 'RT-16', 1190000, '', '', 1600, 8500, 1050, 1200, 3150, 24, 'електричний, 48 В', 'electric, 48 V', 0, 'Для високих стелажів і вузьких проходів від 2,8 м. Щогла висувається вперед, оператор сидить боком і бачить обидва напрямки.', 'For high racks and narrow aisles from 2.8 m. The mast moves forward; the operator sits sideways and sees both directions.' ),
	array( 'navantazhuvach-fe-18', 'forklift-e', 'navantazhuvachi', 'Навантажувач електричний FE-18', 'Electric forklift FE-18', 'FE-18', 748000, 790000, 735000, 1800, 4500, 1070, 1100, 3200, 24, 'електричний, 48 В', 'electric, 48 V', 1, 'Без вихлопу й майже без шуму, тому працює в закритому приміщенні та в нічну зміну.', 'No exhaust and almost no noise, so it works indoors and on a night shift.' ),
	array( 'navantazhuvach-fg-25', 'forklift-gas', 'navantazhuvachi', 'Навантажувач газ-бензин FG-25', 'LPG and petrol forklift FG-25', 'FG-25', 812000, '', '', 2500, 3000, 1100, 1150, 3700, 24, 'газ і бензин, 37 кВт', 'LPG and petrol, 37 kW', 1, 'Працює надворі та в провітрюваному складі. Балон міняють за дві хвилини, чекати зарядки не треба.', 'Works outdoors and in a ventilated warehouse. The cylinder is changed in two minutes, with no waiting for a charge.' ),
	array( 'navantazhuvach-fd-35', 'forklift-diesel', 'navantazhuvachi', 'Навантажувач дизельний FD-35', 'Diesel forklift FD-35', 'FD-35', 934000, 975000, 918000, 3500, 4000, 1220, 1220, 4650, 24, 'дизельний, 36 кВт', 'diesel, 36 kW', 0, 'Для відкритих майданчиків, будматеріалів і важких палет. Пневматичні шини тримають гравій і стики плит.', 'For open yards, building materials and heavy pallets. Pneumatic tyres handle gravel and slab joints.' ),
	array( 'stil-lt-50', 'table', 'stoly', 'Стіл гідравлічний LT-50', 'Lift table LT-50', 'LT-50', 24700, '', '', 500, 880, '', 520, 81, 12, '', '', 1, 'Піднімає деталі на висоту верстака, щоб не нахилятися. Платформа 1040 на 620 мм.', 'Lifts parts to bench height so that nobody has to bend. The platform is 1040 by 620 mm.' ),
);
foreach ( $rows as $i => $r ) {
	$meta = array( '_cp_sku' => $r[5], '_cp_price' => $r[6], '_cp_old' => $r[7], '_cp_promo' => $r[8], '_cp_capacity' => $r[9], '_cp_lift' => $r[10], '_cp_forks' => $r[11], '_cp_width' => $r[12], '_cp_weight' => $r[13], '_cp_warranty' => $r[14], '_cp_engine' => $r[15], '_cp_engine_en' => $r[16], '_cp_stock' => (string) $r[17] );
	$id   = demo_post( 'machine', $r[0], array( $r[3], '<p>' . $r[18] . '</p>', $r[18] ), array( $r[4], '<p>' . $r[19] . '</p>', $r[19] ), $meta, $i );
	wp_set_object_terms( $id, $types[ $r[2] ], 'machine_type' );
	set_post_thumbnail( $id, demo_image( __DIR__ . "/img/{$r[1]}.webp", $r[3] ) );
}

$faq = function ( $h, $list ) {
	$s = "<h2>$h</h2>";
	foreach ( $list as $q => $a ) {
		$s .= "<details><summary>$q</summary><p>$a</p></details>";
	}
	return $s;
};
$home = demo_post( 'page', 'holovna', array( 'Головна', $faq( 'Що питають перед купівлею', array(
	'Чи підніме техніка повну вагу на повну висоту?' => 'Не завжди. Що вище вантаж, то менше можна підняти. Менеджер перевірить це за таблицею виробника для вашої моделі.',
	'Скільки триває доставка?'                       => 'Зі складу 1–3 робочі дні. Під замовлення 3–5 тижнів.',
	'Хто обслуговує техніку?'                        => 'Наші механіки. Перший огляд через 50 мотогодин безкоштовний.',
	'Чи можна спробувати до оплати?'                 => 'Так. Домовтеся про час і приїздіть на склад із палетою, яку возите щодня.',
) ), '', 'Рокли, штабелери, навантажувачі та річтраки. Підбір за вагою й висотою, ціни в гривнях, доставка по Україні.' ),
array( 'Home', $faq( 'Asked before buying', array(
	'Will a machine lift the full weight to the full height?' => 'Not always. The higher the load, the less can be lifted. A manager checks this against the maker’s table for your model.',
	'How long does delivery take?'                            => 'From stock, 1–3 working days. To order, 3–5 weeks.',
	'Who services the machines?'                              => 'Our mechanics. The first check after 50 hours of work is free.',
	'Can I try a machine before paying?'                      => 'Yes. Arrange a time and come to the warehouse with a pallet you move every day.',
) ), '', 'Pallet trucks, stackers, forklifts and reach trucks. Choose by weight and height, delivery across Ukraine.' ) );

demo_post( 'page', 'optom', array( 'Оптом і в лізинг', '<p>Від п’яти одиниць техніки діє окрема ціна. Рахуємо все замовлення разом, моделі можна змішувати.</p><table><thead><tr><th>Одиниць у замовленні</th><th>Знижка</th></tr></thead><tbody><tr><td>5–9</td><td>4 %</td></tr><tr><td>10–19</td><td>7 %</td></tr><tr><td>від 20</td><td>умови за договором</td></tr></tbody></table><h2>Лізинг</h2><p>Навантажувачі та річтраки можна взяти в лізинг на строк від 12 до 48 місяців. Залиште заявку, і ми надішлемо розрахунок платежів.</p>', '', 'Знижки на складську техніку від п’яти одиниць і лізинг від 12 до 48 місяців.' ),
	array( 'Trade and leasing', '<p>From five units there is a separate price. The whole order counts together, and models can be mixed.</p><table><thead><tr><th>Units in the order</th><th>Discount</th></tr></thead><tbody><tr><td>5–9</td><td>4%</td></tr><tr><td>10–19</td><td>7%</td></tr><tr><td>20 or more</td><td>by contract</td></tr></tbody></table><h2>Leasing</h2><p>Forklifts and reach trucks can be leased for 12 to 48 months. Send a request and we will reply with the payments.</p>', '', 'Discounts on warehouse equipment from five units, and leasing for 12 to 48 months.' ) );
demo_post( 'page', 'pro-nas', array( 'Чому ми', '<p>Продаємо лише ту техніку, яку самі й обслуговуємо. Запчастини для кожної моделі з каталогу лежать на складі.</p><h2>Перед купівлею</h2><p>Рахуємо ширину проходу, висоту ярусів і навантаження на підлогу. Якщо вистачить дешевшої моделі, так і скажемо.</p><h2>Після купівлі</h2><ul><li>Навчаємо операторів у день доставки.</li><li>Нагадуємо про планове обслуговування.</li><li>Якщо техніка стала, механік виїздить протягом доби.</li></ul>', '', 'Продаємо техніку, яку самі обслуговуємо: запчастини на складі, навчання операторів, виїзд механіка протягом доби.' ),
	array( 'Why us', '<p>We sell only the machines that we service ourselves. Parts for every model in the catalogue are in stock.</p><h2>Before you buy</h2><p>We check the width of the aisle, the height of the tiers and the load on the floor. If a cheaper model is enough, we say so.</p><h2>After you buy</h2><ul><li>We train the operators on the day of delivery.</li><li>We remind you about planned service.</li><li>If a machine stops, a mechanic comes within a day.</li></ul>', '', 'We sell the machines that we service: parts in stock, operator training, a mechanic within a day.' ) );
demo_post( 'page', 'kontakty', array( 'Контакти', '<table><tbody><tr><th>Кропивницький, склад і офіс</th><td>вул. Прикладна, 1<br>пн–пт 9:00–18:00</td></tr><tr><th>Київ, видача</th><td>вул. Зразкова, 2<br>пн–пт 9:00–17:00</td></tr><tr><th>Львів, видача</th><td>вул. Демонстраційна, 3<br>пн–пт 9:00–17:00</td></tr></tbody></table><p>Телефон +380 00 000 00 00, пошта sklad@example.com. Адреси й номери вигадані.</p>', '', 'Склад і офіс у Кропивницькому, видача в Києві та Львові.' ),
	array( 'Contacts', '<table><tbody><tr><th>Kropyvnytskyi, warehouse and office</th><td>1 Prykladna St<br>Mon–Fri 9:00–18:00</td></tr><tr><th>Kyiv, pick-up</th><td>2 Zrazkova St<br>Mon–Fri 9:00–17:00</td></tr><tr><th>Lviv, pick-up</th><td>3 Demonstratsiina St<br>Mon–Fri 9:00–17:00</td></tr></tbody></table><p>Phone +380 00 000 00 00, email sklad@example.com. The addresses and numbers are invented.</p>', '', 'Warehouse and office in Kropyvnytskyi, pick-up in Kyiv and Lviv.' ) );
demo_front( $home, 'Підйом', 'Складська техніка' );
