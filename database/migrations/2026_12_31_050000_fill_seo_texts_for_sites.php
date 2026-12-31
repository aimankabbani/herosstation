<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Title and description for Google and link previews: [title ar, title en, description ar, description en]. */
    private array $texts = [
        'clan-station' => [
            'كلان ستيشن | صالة بلايستيشن 5 في دمشق',
            'Clan Station | PlayStation 5 Gaming Lounge in Damascus',
            'صالة ألعاب للشباب في دمشق: أجهزة بلايستيشن 4 و5 و20 شاشة، ومشروبات باردة، وأجواء حماسية للعب والتنافس مع الأصدقاء. احجز الآن.',
            'Gaming lounge in Damascus with PlayStation 4 and 5, 20 screens and cold drinks. Come to play, compete and meet other gamers. Book your time now.',
        ],
        'interactive-led-floor' => [
            'أرضية LED التفاعلية في دمشق | سبيس بلانيت',
            'Interactive LED Floor Games in Damascus | Space Planet',
            'اركض واقفز وتحدَّ أصدقاءك على أرضية LED مضيئة تتفاعل مع حركتك. لعبة فردية أو جماعية للأطفال والكبار في سبيس بلانيت، دمشق. احجز الآن.',
            'Run, jump and beat your friends on a glowing floor that reacts to every step. Solo and group games for kids and adults at Space Planet, Damascus.',
        ],
        'billiards-hall' => [
            'صالة بلياردو في دمشق | هيروز ستيشن',
            'Billiards Hall in Damascus | Heroes Station',
            'العب البلياردو في دمشق على طاولات احترافية ومعدات عالية الجودة، في أجواء عصرية تناسب المحترفين والمبتدئين. احجز طاولتك الآن.',
            'Play billiards in Damascus on professional tables with quality equipment, in a modern hall for beginners and experts alike. Book your table now.',
        ],
        'bowling-hall' => [
            'صالة بولينغ في دمشق، 12 ممراً | هيروز ستيشن',
            'Bowling in Damascus, 12 Lanes | Heroes Station',
            'بولينغ في دمشق على 12 ممراً حديثاً لكل المستويات، مع تنس طاولة ومقهى يقدم القهوة والعصائر الطازجة. اجمع أصدقاءك واحجز ممرك الآن.',
            'Go bowling in Damascus on 12 modern lanes for every skill level, with table tennis and a café on site. Bring your friends and book your lane now.',
        ],
        'crunchies-restaurant' => [
            'مطعم كرانشيز | وجبات سريعة في دمشق',
            'Crunchies Restaurant | Fast Food in Damascus',
            'وجبات سريعة بمكونات طازجة ونكهات مميزة في مطعم كرانشيز لدى هيروز ستيشن، دمشق. المكان المثالي لوجبة لذيذة بعد يوم من اللعب.',
            'Fast food made with fresh ingredients and bold flavors at Crunchies, Heroes Station Damascus. The easy place for a tasty meal after a day of games.',
        ],
        'event-station' => [
            'ايفينت ستيشن | تنظيم حفلات ومناسبات في دمشق',
            'Event Station | Parties and Events in Damascus',
            'أعياد ميلاد وحفلات زفاف ومؤتمرات في دمشق مع الديكور والضيافة والدي جي والصوت والإضاءة، داخل الصالة أو في مكانك. تواصل معنا للحجز.',
            'Birthdays, weddings and conferences in Damascus with decoration, catering, DJ, sound and lighting, in our venue or at your place. Contact us to book.',
        ],
        'fun-land' => [
            'فن لاند | ألعاب وترامبولين في اللاذقية',
            'Fun Land | Arcade and Trampolines in Latakia',
            'ترامبولين و108 ألعاب فيديو للأطفال والكبار في أورانج مول، الطابق الثالث، اللاذقية. مكان ممتع وآمن لكل العائلة.',
            'Trampolines and 108 video games for kids and adults at Orange Mall, third floor, Latakia. A safe and lively place for the whole family.',
        ],
        'fun-world' => [
            'عالم المرح | ألعاب أطفال وأعياد ميلاد في دمشق',
            'Fun World | Kids Play and Birthdays in Damascus',
            'صالة ألعاب للأطفال من 4 إلى 14 عاماً في داماسكينو مول، الطابق B2، دمشق: ألعاب آمنة وأنشطة ممتعة وحفلات أعياد ميلاد لا تُنسى.',
            'Safe games and fun activities for children aged 4 to 14 at Damaskino Mall, floor B2, Damascus. A magical place for birthday parties too.',
        ],
        'go-kart' => [
            'كارتينغ في دمشق | أول صالة مغلقة في سورية',
            'Go-Kart Damascus | First Indoor Karting in Syria',
            'تسابق في أول صالة كارتينغ مغلقة في سورية: مسار مليء بالمنعطفات، ومعايير سلامة عالية، وإرشادات كاملة قبل كل سباق. احجز سباقك الآن.',
            'Race at the first indoor go-kart arena in Syria: a track full of curves, high safety standards and full instructions before you start. Book now.',
        ],
        'gym-station' => [
            'جيم ستيشن | نادي رياضي للنساء والرجال بدمشق',
            'Gym Station | Gym for Men and Women in Damascus',
            'نادٍ رياضي مكيّف بأجهزة احترافية، وأوقات تدريب منفصلة للنساء والرجال، وبار صحي. اشتراكات شهرية ونصف سنوية وسنوية. اشترك الآن.',
            'Air-conditioned gym with professional equipment, separate sessions for men and women, and a healthy bar. Monthly, six-month and yearly plans.',
        ],
        'idol-land' => [
            'ايدول لاند | تعليم وترفيه للأطفال في دمشق',
            'Idol Land | Learning Through Play in Damascus',
            'أنشطة تعليمية ممتعة للأطفال من 6 إلى 14 عاماً في داماسكينو مول، دمشق: صناعة العطور والصابون والدمى، وتزيين الحلويات، والليغو، وسينما.',
            'Children aged 6 to 14 learn by making perfume, soap, dolls and cupcakes, building LEGO and watching films. At Damaskino Mall, Damascus.',
        ],
        'nintendo' => [
            'صالة نينتندو العائلية في دمشق | سبيس بلانيت',
            'Nintendo Family Gaming in Damascus | Space Planet',
            'العب ماريو كارت وسوبر سماش بروز وجست دانس وزيلدا مع العائلة والأصدقاء، مع قسم VIP خاص وشاشة كبيرة. في سبيس بلانيت، دمشق. احجز الآن.',
            'Play Mario Kart, Super Smash Bros., Just Dance and Zelda with family and friends, with a private VIP room and big screen. Space Planet, Damascus.',
        ],
        'pop-up' => [
            'بوب أب | شخصيات ترفيهية للحفلات والمناسبات',
            'Pop-Up Characters | Entertainers for Your Event',
            'شخصيات ترفيهية تتفاعل مع ضيوفك في أعياد الميلاد وحفلات الزفاف والافتتاحات والمهرجانات، بأداء مدرَّب واحترافي. تواصل معنا لحجز شخصيتك.',
            'Trained characters who entertain your guests at birthdays, weddings, openings and festivals. Fun for children or elegant for formal events.',
        ],
        'qt-store' => [
            'متجر كيوتي | هدايا وألعاب في دمشق',
            'QT Store | Gifts and Toys in Damascus',
            'هدايا عصرية وألعاب ترفيهية وتعليمية وإكسسوارات وديكورات منزلية وقرطاسية لكل الأعمار. اعثر على هديتك المميزة في متجر كيوتي، دمشق.',
            'Trendy gifts, fun and educational toys, accessories, home décor and stationery for all ages. Find the perfect present at QT Store, Damascus.',
        ],
        'space-planet' => [
            'سبيس بلانيت | مركز ترفيه عائلي في دمشق',
            'Space Planet | Family Entertainment in Damascus',
            'ألعاب فيديو وواقع افتراضي وترامبولين ومتاهات ورسم على الوجوه في مكان واحد وآمن. سبيس بلانيت، يوم ممتع للأطفال والمراهقين في دمشق.',
            'Video games, virtual reality, trampolines, mazes and face painting in one safe place. Space Planet is a full day out for kids and teens in Damascus.',
        ],
    ];

    private const FIELDS = ['seo_title_ar', 'seo_title_en', 'seo_description_ar', 'seo_description_en'];

    public function up(): void
    {
        foreach (DB::table('sites')->get(['id', 'slug', 'settings']) as $site) {
            $texts = $this->texts[strtolower($site->slug)] ?? null;

            if (! $texts) {
                continue;
            }

            $settings = json_decode($site->settings ?? '', true) ?: [];

            // Texts already written in the admin stay as they are.
            foreach (array_combine(self::FIELDS, $texts) as $field => $text) {
                $settings[$field] = ($settings[$field] ?? null) ?: $text;
            }

            DB::table('sites')->where('id', $site->id)->update([
                'settings' => json_encode($settings, JSON_UNESCAPED_UNICODE),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        foreach (DB::table('sites')->get(['id', 'slug', 'settings']) as $site) {
            $settings = json_decode($site->settings ?? '', true) ?: [];

            foreach (array_combine(self::FIELDS, $this->texts[strtolower($site->slug)] ?? [null, null, null, null]) as $field => $text) {
                if ($text !== null && ($settings[$field] ?? null) === $text) {
                    unset($settings[$field]);
                }
            }

            DB::table('sites')->where('id', $site->id)->update(['settings' => json_encode($settings, JSON_UNESCAPED_UNICODE)]);
        }
    }
};
