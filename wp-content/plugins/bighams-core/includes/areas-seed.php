<?php
/**
 * Starter content for the five area pages (loaded once by areas.php).
 * Facts: City of Lubbock / Census 2020 / Texas Historical Commission / VisitLubbock.
 * Distances are approximate driving distances from each Bigham's location.
 */

defined( 'ABSPATH' ) || exit;

function bh_area_seed_data() {
	return array(

		array(
			'slug'      => 'tech-terrace',
			'title'     => 'Tech Terrace',
			'place'     => 'Tech Terrace, Lubbock, Texas',
			'kind'      => 'neighborhood',
			'headline'  => 'Texas BBQ Near Tech Terrace',
			'locations' => '19th-street-quaker, 82nd-street',
			'distance'  => 'about 1 mile west on 19th Street',
			'seo_title' => 'BBQ Near Tech Terrace & Texas Tech | Bigham\'s Smokehouse Lubbock',
			'seo_desc'  => 'The closest Bigham\'s Smokehouse to Tech Terrace and Texas Tech is at 19th St & Quaker, about a mile west. Brisket, ribs, drive-thru, happy hour and catering.',
			'summary'   => 'The closest Bigham\'s Smokehouse to Tech Terrace is at 4302 19th Street (19th St & Quaker Ave), about a mile west of the neighborhood straight down 19th Street. It has dine-in, carry-out, online ordering for pickup, and happy hour every day from 3–6pm.',
			'content'   => <<<'HTML'
<h2>The Bigham's closest to Tech Terrace</h2>
<p>Tech Terrace sits right across from Texas Tech University, stretching from 19th Street and Indiana Avenue south to 34th Street. It is one of Lubbock's oldest neighborhoods, first platted in 1925, with tree-lined streets and a mix of longtime families, Tech faculty and students.</p>
<p>Our <strong>19th St &amp; Quaker</strong> location is the easy pick for Tech Terrace. Head west on 19th Street from Indiana and you will find us at <strong>4302 19th Street</strong>, about a mile from the edge of the neighborhood. Most of Tech Terrace is a five-minute drive away.</p>

<h2>What neighbors order</h2>
<ul>
<li><strong>Weeknight dinner:</strong> a meat plate with two sides, Texas toast and a 20 oz. drink, or a family pack that feeds six.</li>
<li><strong>Happy hour:</strong> every day from 3–6pm at 19th St &amp; Quaker.</li>
<li><strong>By the pound:</strong> sliced brisket smoked 12–14 hours, turkey, ribs and sausage. Plan on about half a pound of meat per person.</li>
<li><strong>Scratch sides and cobbler:</strong> white cheddar mac 'n cheese, green chile cream corn, pinto beans and peach cobbler, from a single serving up to a full pan.</li>
</ul>

<h2>Game days, department lunches and gatherings</h2>
<p>Living this close to campus means a lot of game-day crowds, watch parties and office lunches. Our catering packages start with the Sandwich Meal Deal for teams and offices, and All The Fixin's when you want the full Texas BBQ spread with three meats and three sides. Catering needs 24 hours' notice (7 days for 200+ guests), and you can pick it up at 19th St &amp; Quaker or ask us about delivery.</p>

<h2>Family-owned since 1978</h2>
<p>Don Bigham opened his first BBQ joint in Lubbock in 1978. Today his wife Joyce and son Nick run three Bigham's Smokehouse locations, still smoking brisket low and slow every day. Tech Terrace has been part of that story from the start.</p>
HTML,
			'faqs'      => "What is the closest BBQ restaurant to Tech Terrace? | Bigham's Smokehouse at 4302 19th Street (19th St & Quaker Ave) is about a mile west of Tech Terrace, straight down 19th Street.\n" .
				"Is there BBQ near Texas Tech University? | Yes. Bigham's Smokehouse on 19th Street at Quaker Avenue is a short drive west of the Texas Tech campus and Tech Terrace, with dine-in, carry-out and online ordering for pickup.\n" .
				"Does the 19th Street Bigham's have a happy hour? | Yes. Happy hour at Bigham's 19th St & Quaker is every day from 3–6pm.\n" .
				"Can Bigham's cater a Texas Tech game day or office lunch? | Yes. Catering packages include the Sandwich Meal Deal and the All The Fixin's spread. Orders need 24 hours' notice, or 7 days for 200+ guests.",
		),

		array(
			'slug'      => 'lakeridge-south-lubbock',
			'title'     => 'LakeRidge & South Lubbock',
			'place'     => 'LakeRidge, Lubbock, Texas',
			'kind'      => 'neighborhood',
			'headline'  => 'Texas BBQ Near LakeRidge & South Lubbock',
			'locations' => '82nd-street, milwaukee-avenue',
			'distance'  => 'about 2–3 miles',
			'seo_title' => 'BBQ Near LakeRidge & South Lubbock | Bigham\'s Smokehouse 82nd St',
			'seo_desc'  => 'Bigham\'s Smokehouse on 82nd St at Indiana Ave is the closest Texas BBQ to LakeRidge and South Lubbock: brisket, ribs, family packs, a private dining room and catering.',
			'summary'   => 'The closest Bigham\'s Smokehouse to LakeRidge and South Lubbock is at 3312 82nd Street (82nd St & Indiana Ave), about 2–3 miles from the LakeRidge Country Club area. It offers dine-in, carry-out, online ordering for pickup and a private dining room for up to 20 guests.',
			'content'   => <<<'HTML'
<h2>The Bigham's closest to LakeRidge</h2>
<p>LakeRidge is the golf-course community around LakeRidge Country Club on Vicksburg Avenue in South Lubbock (ZIP 79424). Our <strong>82nd Street</strong> location, at <strong>3312 82nd Street</strong> on the corner of Indiana Avenue, is just a few minutes east, about 2–3 miles from the club.</p>
<p>If you are farther west in South Lubbock, our <strong>Milwaukee Avenue</strong> location at 50th Street and Milwaukee is the other easy option, and it stays open later on weekends.</p>

<h2>Built for family dinners and neighborhood get-togethers</h2>
<ul>
<li><strong>Family packs that feed six:</strong> the Pit Master Pack (brisket, original sausage and three sides), the Sandwich Pack and the Big Baker Bag.</li>
<li><strong>Meat by the pound:</strong> sliced brisket, chopped BBQ, turkey breast, pulled pork, St. Louis ribs and sausage. Plan on about half a pound per person.</li>
<li><strong>Pans of sides and cobbler:</strong> mac 'n cheese, green chile cream corn, green beans with bacon, potato salad and five kinds of cobbler.</li>
</ul>

<h2>Private dining on 82nd Street</h2>
<p>The 82nd Street location has a private dining room for up to 20 guests, a good fit for birthday dinners, rehearsal dinners, HOA and club meetings, or a team celebration. For bigger groups, our catering team can bring the BBQ to you, whether it is a golf outing, a block party or an office lunch. Catering needs 24 hours' notice (7 days for 200+ guests).</p>

<h2>Family-owned since 1978</h2>
<p>Bigham's Smokehouse has been smoking brisket in Lubbock since Don Bigham opened in 1978. Joyce and Nick Bigham run the business today, and our three locations cover the south, west and central parts of the city.</p>
HTML,
			'faqs'      => "What is the closest BBQ restaurant to LakeRidge in Lubbock? | Bigham's Smokehouse at 3312 82nd Street (82nd St & Indiana Ave) is about 2–3 miles from the LakeRidge Country Club area.\n" .
				"Is there a BBQ restaurant with a private room in South Lubbock? | Yes. Bigham's Smokehouse on 82nd Street has a private dining room for up to 20 guests.\n" .
				"Which Bigham's is open latest in South Lubbock? | The Milwaukee Avenue location at 5012 Milwaukee Ave is open until 9pm Tuesday–Thursday and Sunday, and until 10pm Friday and Saturday.\n" .
				"Can Bigham's cater an event at LakeRidge? | Yes. Bigham's caters golf outings, neighborhood parties and office events with pickup, delivery or full-service options. Orders need 24 hours' notice.",
		),

		array(
			'slug'      => 'wolfforth',
			'title'     => 'Wolfforth',
			'place'     => 'Wolfforth, Texas',
			'kind'      => 'city',
			'headline'  => 'Texas BBQ Near Wolfforth',
			'locations' => 'milwaukee-avenue, 82nd-street',
			'distance'  => 'about 5 miles, roughly 10 minutes',
			'seo_title' => 'BBQ Near Wolfforth, TX | Bigham\'s Smokehouse on Milwaukee Ave',
			'seo_desc'  => 'The closest Bigham\'s Smokehouse to Wolfforth is on Milwaukee Ave at 50th St in Lubbock, about 10 minutes away. Brisket, ribs, family packs and catering for Frenship teams.',
			'summary'   => 'The closest Bigham\'s Smokehouse to Wolfforth is at 5012 Milwaukee Avenue (50th St & Milwaukee Ave) on the west side of Lubbock, about 5 miles and roughly 10 minutes away. It is open until 9pm Tuesday–Thursday and Sunday and until 10pm Friday and Saturday.',
			'content'   => <<<'HTML'
<h2>The Bigham's closest to Wolfforth</h2>
<p>Wolfforth sits on US 62/82 and FM 179 about 11 miles southwest of downtown Lubbock. It has grown quickly, from 5,521 residents at the 2020 census to an estimated 7,000+ today, and it is home to several Frenship ISD campuses.</p>
<p>For Wolfforth, our <strong>Milwaukee Avenue</strong> location is the closest. You will find us at <strong>5012 Milwaukee Avenue</strong>, at 50th Street, about 5 miles from Wolfforth on the west edge of Lubbock. It also has the latest hours of our three locations.</p>

<h2>Feeding Frenship families and teams</h2>
<p>Frenship ISD was formed in 1935 when four rural communities, Wolfforth among them, joined into one district. Today it serves thousands of students, and that means team dinners, booster club meetings, band banquets and end-of-season parties. Our catering is built for exactly that:</p>
<ul>
<li><strong>Sandwich Meal Deal:</strong> individually built smoked-meat sandwiches with sides, the easiest way to feed a team.</li>
<li><strong>All The Fixin's:</strong> three slow-smoked meats, three sides, Texas toast, sauce, pickles, onions and paper goods.</li>
<li><strong>Frito Pie Bar and Stuffed Baker Bar:</strong> build-your-own favorites for a crowd.</li>
</ul>
<p>Catering needs 24 hours' notice, or 7 days for groups of 200 or more. Pick up on Milwaukee Avenue or ask us about delivery to Wolfforth.</p>

<h2>Dinner on the way home</h2>
<p>Order online for pickup and grab dinner on your way back to Wolfforth: a Pit Master Pack that feeds six, meat by the pound, or plates and sandwiches for everyone. Our brisket is smoked 12–14 hours, and our ribs come out tender and falling off the bone.</p>

<h2>Family-owned since 1978</h2>
<p>Don Bigham opened Bigham's in Lubbock in 1978. His wife Joyce and son Nick still run the business, with three locations across Lubbock.</p>
HTML,
			'faqs'      => "Where is the closest BBQ to Wolfforth, Texas? | Bigham's Smokehouse at 5012 Milwaukee Avenue (50th St & Milwaukee Ave) in Lubbock is about 5 miles from Wolfforth, roughly a 10-minute drive.\n" .
				"Does Bigham's cater for Frenship ISD teams and events? | Yes. Bigham's caters team dinners, booster club meetings and school events with packages like the Sandwich Meal Deal and All The Fixin's. Orders need 24 hours' notice, or 7 days for 200+ guests.\n" .
				"What are the hours at Bigham's on Milwaukee Avenue? | Tuesday–Thursday and Sunday 11am–9pm, Friday–Saturday 11am–10pm, closed Mondays.\n" .
				"Can I order Bigham's online for pickup from Wolfforth? | Yes. Order online and pick up at the Milwaukee Avenue location on your way home.",
		),

		array(
			'slug'      => 'shallowater',
			'title'     => 'Shallowater',
			'place'     => 'Shallowater, Texas',
			'kind'      => 'city',
			'headline'  => 'Texas BBQ Near Shallowater',
			'locations' => '19th-street-quaker, milwaukee-avenue',
			'distance'  => 'about 10–12 miles, roughly 15–20 minutes',
			'seo_title' => 'BBQ Near Shallowater, TX | Bigham\'s Smokehouse Lubbock',
			'seo_desc'  => 'Coming from Shallowater? The closest Bigham\'s Smokehouse locations are 19th St & Quaker and Milwaukee Ave in west Lubbock, about 15–20 minutes away. Brisket, ribs and catering.',
			'summary'   => 'From Shallowater, the closest Bigham\'s Smokehouse locations are 19th St & Quaker (4302 19th Street) and Milwaukee Avenue (5012 Milwaukee Ave), both on the west side of Lubbock about 10–12 miles away, roughly 15–20 minutes by car.',
			'content'   => <<<'HTML'
<h2>The Bigham's closest to Shallowater</h2>
<p>Shallowater sits on US 84 about 12 miles northwest of Lubbock. Settled around 1909 as a farm marketing center, it is home to just under 3,000 people (2,964 at the 2020 census) and the Shallowater ISD Mustangs.</p>
<p>Two Bigham's Smokehouse locations are an easy drive from Shallowater:</p>
<ul>
<li><strong>19th St &amp; Quaker</strong>, 4302 19th Street, with happy hour every day from 3–6pm.</li>
<li><strong>Milwaukee Avenue</strong>, 5012 Milwaukee Ave at 50th Street, open until 9pm most nights and 10pm on Fridays and Saturdays.</li>
</ul>
<p>Both are about 10–12 miles away, roughly 15–20 minutes depending on where you start.</p>

<h2>Worth the drive into town</h2>
<p>If you are making the trip, order online ahead of time and your food will be ready when you get there. Families from Shallowater often stock up:</p>
<ul>
<li><strong>Family packs</strong> that feed six, like the Pit Master Pack with brisket, original sausage and three sides.</li>
<li><strong>Meat by the pound</strong>, from sliced brisket smoked 12–14 hours to turkey, pulled pork and St. Louis ribs.</li>
<li><strong>Pans of sides and cobbler</strong> for Sunday dinners, church suppers and holidays.</li>
</ul>

<h2>Catering for Shallowater events</h2>
<p>From Mustang team dinners and church gatherings to farm and ranch crews, we cater groups of every size. Choose a package like All The Fixin's or the Sandwich Meal Deal, give us 24 hours' notice (7 days for 200+ guests), and pick up in Lubbock or ask us about delivery to Shallowater.</p>

<h2>Family-owned since 1978</h2>
<p>Bigham's Smokehouse has served the Lubbock area since Don Bigham opened in 1978. The Bigham family still runs all three locations today.</p>
HTML,
			'faqs'      => "Where is the closest BBQ to Shallowater, Texas? | The closest Bigham's Smokehouse locations to Shallowater are 19th St & Quaker (4302 19th Street) and Milwaukee Avenue (5012 Milwaukee Ave) in west Lubbock, about 15–20 minutes away.\n" .
				"Can I order ahead from Shallowater? | Yes. Order online for pickup before you leave Shallowater, and your food will be ready when you arrive.\n" .
				"Does Bigham's cater in Shallowater? | Bigham's caters groups of every size. Pick up your order in Lubbock or ask about delivery to Shallowater when you request a quote. Orders need 24 hours' notice.",
		),

		array(
			'slug'      => 'slaton',
			'title'     => 'Slaton',
			'place'     => 'Slaton, Texas',
			'kind'      => 'city',
			'headline'  => 'Texas BBQ Near Slaton',
			'locations' => '82nd-street',
			'distance'  => 'about 15 miles, roughly 20–25 minutes',
			'seo_title' => 'BBQ Near Slaton, TX | Bigham\'s Smokehouse 82nd St, Lubbock',
			'seo_desc'  => 'From Slaton, the closest Bigham\'s Smokehouse is on 82nd St at Indiana Ave in south Lubbock, about 20–25 minutes up US 84. Brisket, ribs, family packs and catering.',
			'summary'   => 'From Slaton, the closest Bigham\'s Smokehouse is at 3312 82nd Street (82nd St & Indiana Ave) in south Lubbock, about 15 miles away, roughly 20–25 minutes by car. Order online for pickup or call ahead for catering.',
			'content'   => <<<'HTML'
<h2>The Bigham's closest to Slaton</h2>
<p>Slaton sits on US 84 about 16 miles southeast of Lubbock. The Santa Fe Railroad founded the town in 1911 and named it for rancher and banker O.L. Slaton, and German families were among its first settlers. Its 1912 Harvey House on Railroad Avenue is a Recorded Texas Historic Landmark. About 5,900 people call Slaton home (5,858 at the 2020 census).</p>
<p>From Slaton, our <strong>82nd Street</strong> location is the closest. It is at <strong>3312 82nd Street</strong>, on the corner of Indiana Avenue in south Lubbock, about 15 miles away.</p>

<h2>Make the trip count</h2>
<p>Order online before you head up US 84 and your food will be ready when you walk in. Slaton families often pick up:</p>
<ul>
<li><strong>The Pit Master Pack</strong>, feeding six with brisket, original sausage, three sides, sauce and Texas toast.</li>
<li><strong>Meat by the pound</strong>: sliced brisket, chopped BBQ, turkey, pulled pork, ribs and sausage. Figure about half a pound per person.</li>
<li><strong>Cobbler by the pan</strong>: peach, cherry, apple, pecan or blackberry.</li>
</ul>
<p>The 82nd Street location also has a private dining room for up to 20 guests if you want to bring the whole family into town.</p>

<h2>Catering for Slaton gatherings</h2>
<p>Church suppers, Tiger team dinners, reunions and work crews: we cater all of them. Packages start with the Sandwich Meal Deal and the Frito Pie Bar, and All The Fixin's brings the full Texas BBQ spread. Catering needs 24 hours' notice (7 days for 200+ guests). Pick up on 82nd Street or ask us about delivery to Slaton when you request a quote.</p>

<h2>Family-owned since 1978</h2>
<p>Don Bigham opened Bigham's Smokehouse in Lubbock in 1978, and the Bigham family has run it ever since.</p>
HTML,
			'faqs'      => "Where is the closest BBQ to Slaton, Texas? | Bigham's Smokehouse at 3312 82nd Street (82nd St & Indiana Ave) in south Lubbock is the closest Bigham's to Slaton, about 15 miles away.\n" .
				"How long is the drive from Slaton to Bigham's? | About 20–25 minutes by car to the 82nd Street location in south Lubbock.\n" .
				"Does Bigham's cater events in Slaton? | Yes. Bigham's caters church suppers, team dinners, reunions and work events. Pick up in Lubbock or ask about delivery to Slaton. Orders need 24 hours' notice, or 7 days for 200+ guests.",
		),
	);
}
