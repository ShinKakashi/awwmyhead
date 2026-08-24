<?php
// includes/tutorial_ai.php
// AI Tutorial Recommender
// Kapag may bagsak na subject ang estudyante (final_grade < 75), magre-recommend
// ang AI ng mga YouTube video tutorials na related sa subject na yun.
//
// Optional: para mag-embed ng aktwal na mga video, maglagay ng free YouTube Data API v3
// key sa system_settings: setting_group='ai', setting_key='youtube_api_key'.
// Kapag walang key, may "Search on YouTube" button pa rin na may AI-generated query.

require_once __DIR__ . '/../config/database.php';

if (!defined('YOUTUBE_API_MAX_VIDEOS')) {
    define('YOUTUBE_API_MAX_VIDEOS', 3);
}

/**
 * Build a smart YouTube search query from a subject name.
 * Keyword matching style follows aiSubjectTip() in modules/ai/chatbot.php.
 * @param string $subject_name Subject name from the subjects table
 * @param string $grade_level e.g. "Grade 11"
 * @param string $term e.g. "1st Quarter"
 * @return string Search query
 */
function aiTutorialQuery($subject_name, $grade_level = '', $term = '')
{
    $s = strtolower((string)$subject_name);

    // Map common PH JHS/SHS subjects to clearer search topics
    $topics = [
        'statistics'       => 'statistics and probability',
        'probability'      => 'statistics and probability',
        'general math'     => 'general mathematics',
        'pre-calculus'     => 'pre calculus',
        'calculus'         => 'basic calculus',
        'biology'          => 'general biology',
        'chemistry'        => 'general chemistry',
        'physics'          => 'general physics',
        'earth'            => 'earth and life science',
        'physical science' => 'physical science',
        'komunikasyon'     => 'komunikasyon at pananaliksik tagalog lesson',
        'pagbasa'          => 'pagbasa at pagsusuri tagalog lesson',
        'panitikan'        => 'panitikan tagalog lesson',
        'pananaliksik'     => 'pananaliksik tagalog lesson',
        'literature'       => '21st century literature lesson',
        'creative writing' => 'creative writing lesson',
        'non-fiction'      => 'creative non-fiction lesson',
        'reading and writing' => 'reading and writing skills shs lesson',
        'social scienc'    => 'social sciences lesson',
        'trends'           => 'trends networks and critical thinking lesson',
        'politics'         => 'philippine politics and governance lesson',
        'culture'          => 'understanding culture society and politics lesson',
        'computer systems' => 'computer systems servicing tutorial',
        'programming'      => 'computer programming tutorial',
        'empowerment'      => 'empowerment technologies ict tutorial',
        'media'            => 'media and information literacy lesson',
        'entrepreneur'     => 'entrepreneurship shs lesson',
        'applied econ'     => 'applied economics shs lesson',
        'organization'     => 'organization and management shs lesson',
        'disaster'         => 'disaster readiness and risk reduction lesson',
        'contemporary art' => 'contemporary philippine arts from the regions lesson',
        'research'         => 'practical research lesson',
        'pe and health'    => 'physical education and health lesson',
        'mapeh'            => 'mapeh lesson',
        'araling panlipunan' => 'araling panlipunan tagalog lesson',
        'edukasyon'        => 'edukasyon sa pagpapakatao tagalog lesson',
        'esp'              => 'edukasyon sa pagpapakatao tagalog lesson',
        'values'           => 'edukasyon sa pagpapakatao tagalog lesson',
        'math'             => 'mathematics',
        'science'          => 'science',
        'english'          => 'english grammar lesson',
        'filipino'         => 'filipino subject tagalog lesson',
        'tle'              => 'tle lesson',
    ];

    $topic = (string)$subject_name;
    foreach ($topics as $key => $mapped) {
        if (strpos($s, $key) !== false) {
            $topic = $mapped;
            break;
        }
    }

    // Tagalog subjects get better results without an extra "tagalog" duplicate,
    // kaya hindi na idadagdag dito. Grade level + term makes results more specific.
    $parts = array_filter([
        $topic,
        strtolower(trim((string)$grade_level)),
        strtolower(trim((string)$term)),
        'tutorial',
    ]);
    return implode(' ', $parts);
}

/**
 * Simple HTTP GET with cURL (preferred) falling back to file_get_contents.
 * @return string|false Response body or false on failure
 */
function aiHttpGet($url)
{
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 6,
            CURLOPT_CONNECTTIMEOUT => 4,
        ]);
        $body = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return ($body !== false && $code >= 200 && $code < 300) ? $body : false;
    }

    $ctx = stream_context_create(['http' => ['timeout' => 6]]);
    $body = @file_get_contents($url, false, $ctx);
    return $body !== false ? $body : false;
}

/**
 * Search YouTube Data API v3 for embeddable tutorial videos.
 * Returns [] kapag walang API key o nabigo ang request (graceful fallback).
 * @param string $query Search query
 * @param int $limit Max number of videos
 * @return array List of ['video_id','title','channel','thumb']
 */
function aiFetchYoutubeVideos($query, $limit = YOUTUBE_API_MAX_VIDEOS)
{
    static $cache = [];
    if (isset($cache[$query])) {
        return $cache[$query];
    }

    $setting = getRecord(
        "SELECT setting_value FROM system_settings
         WHERE setting_group = 'ai' AND setting_key = 'youtube_api_key'"
    );
    $api_key = trim($setting['setting_value'] ?? '');
    if ($api_key === '') {
        return [];
    }

    $url = 'https://www.googleapis.com/youtube/v3/search?' . http_build_query([
        'part'            => 'snippet',
        'q'               => $query,
        'type'            => 'video',
        'videoEmbeddable' => 'true',
        'safeSearch'      => 'strict',
        'maxResults'      => $limit,
        'key'             => $api_key,
    ]);

    $videos = [];
    $data = json_decode(aiHttpGet($url), true);
    foreach (($data['items'] ?? []) as $item) {
        if (($item['id']['kind'] ?? '') !== 'youtube#video') continue;
        $vid = $item['id']['videoId'] ?? '';
        if ($vid === '') continue;
        $videos[] = [
            'video_id' => $vid,
            'title'    => $item['snippet']['title'] ?? 'Tutorial Video',
            'channel'  => $item['snippet']['channelTitle'] ?? '',
            'thumb'    => 'https://i.ytimg.com/vi/' . rawurlencode($vid) . '/mqdefault.jpg',
        ];
    }

    $cache[$query] = $videos;
    return $videos;
}

/**
 * Get AI-recommended tutorials for one failed subject.
 * @param string $subject_name Subject name
 * @param string $grade_level Student's grade level
 * @param string $term Quarter/term of the failing grade
 * @return array ['query','search_url','videos']
 */
function aiGetTutorials($subject_name, $grade_level = '', $term = '')
{
    $query = aiTutorialQuery($subject_name, $grade_level, $term);
    return [
        'query'      => $query,
        'search_url' => 'https://www.youtube.com/results?search_query=' . urlencode($query),
        'videos'     => aiFetchYoutubeVideos($query),
    ];
}

/**
 * Filter grade rows down to failed subjects only.
 * Passing mark is 75 (same rule used across EGRADEPRO).
 * @param array $grades Rows containing final_grade
 * @return array Failed rows, sorted lowest grade first
 */
function aiFailedSubjects(array $grades)
{
    $failed = array_values(array_filter($grades, function ($g) {
        return isset($g['final_grade']) && (float)$g['final_grade'] < 75;
    }));
    usort($failed, function ($a, $b) {
        return (float)$a['final_grade'] - (float)$b['final_grade'];
    });
    return $failed;
}

/**
 * Render the academic warning modal + AI tutorial recommendations.
 * Call once per page, ideally right before </body>.
 * Auto-opens once per browser session (sessionStorage flag) so it does not
 * annoy the student on every page load; a floating button can reopen it.
 * @param array $items Each item: ['subject' => grade_row, 'tutorials' => aiGetTutorials() result]
 * @param bool $auto_open Whether the modal auto-pops on page load
 */
function aiRenderTutorialWarning(array $items, $auto_open = true)
{
    if (empty($items)) return;
    ?>
<!-- AI Academic Warning + Tutorial Recommendations -->
<div class="modal fade" id="aiTutorialModal" tabindex="-1" aria-labelledby="aiTutorialModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="aiTutorialModalLabel">
                    <i class="fas fa-triangle-exclamation me-2"></i>Academic Warning
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning d-flex align-items-start gap-2 mb-4" role="alert">
                    <i class="fas fa-robot mt-1"></i>
                    <div>
                        <strong>AI Assistant:</strong> Based on your grades, you are currently
                        <strong>failing <?php echo count($items); ?></strong>
                        subject<?php echo count($items) > 1 ? 's' : ''; ?>.
                        Here are recommended video tutorials to help you catch up.
                    </div>
                </div>

                <?php foreach ($items as $idx => $item):
                    $sub = $item['subject'];
                    $tut = $item['tutorials'];
                    $name = htmlspecialchars($sub['subject_name']);
                    $term = htmlspecialchars($sub['term'] ?? '');
                ?>
                <div class="card border-0 shadow-sm rounded-3 mb-3">
                    <div class="card-header bg-white border-0 pt-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <h6 class="mb-0"><i class="fas fa-book text-primary me-2"></i><?php echo $name; ?></h6>
                        <span class="badge bg-danger">Failed &bull; <?php echo number_format((float)$sub['final_grade'], 2); ?>%<?php echo $term !== '' ? ' &bull; ' . $term : ''; ?></span>
                    </div>
                    <div class="card-body pt-2">
                        <?php if (!empty($tut['videos'])): ?>
                        <p class="text-muted small mb-3"><i class="fas fa-wand-magic-sparkles me-1"></i>AI-recommended tutorials for <strong><?php echo $name; ?></strong>:</p>
                        <div class="row g-3">
                            <?php foreach ($tut['videos'] as $v):
                                $vid = htmlspecialchars($v['video_id']);
                                $title = htmlspecialchars($v['title'], ENT_QUOTES);
                            ?>
                            <div class="col-12 col-md-6">
                                <div class="ratio ratio-16x9 rounded-3 overflow-hidden shadow-sm">
                                    <iframe src="https://www.youtube-nocookie.com/embed/<?php echo $vid; ?>?rel=0"
                                        title="<?php echo $title; ?>"
                                        loading="lazy"
                                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                        referrerpolicy="strict-origin-when-cross-origin"
                                        allowfullscreen></iframe>
                                </div>
                                <p class="small text-muted mt-2 mb-0"><?php echo htmlspecialchars($v['title']); ?></p>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php else: ?>
                        <div class="border rounded-3 p-3 bg-light text-center">
                            <i class="fab fa-youtube fa-2x text-danger d-block mb-2"></i>
                            <p class="mb-3">Watch free <strong><?php echo $name; ?></strong> video tutorials on YouTube:</p>
                            <a href="<?php echo htmlspecialchars($tut['search_url']); ?>" target="_blank" rel="noopener"
                                class="btn btn-danger btn-sm">
                                <i class="fab fa-youtube me-1"></i> Open tutorials for <?php echo $name; ?>
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>

                <p class="text-center text-muted small mb-0 mt-2">
                    <i class="fas fa-lightbulb me-1"></i>Tip: Watch one tutorial per day and take notes while watching.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<button type="button" class="btn btn-danger rounded-circle shadow"
    onclick="aiReopenTutorials()" aria-label="Show AI tutorial recommendations"
    style="position: fixed; bottom: 20px; right: 20px; width: 48px; height: 48px; z-index: 1040;">
    <i class="fab fa-youtube"></i>
</button>

<script>
function aiReopenTutorials() {
    var el = document.getElementById('aiTutorialModal');
    if (el) bootstrap.Modal.getOrCreateInstance(el).show();
}
document.addEventListener('DOMContentLoaded', function () {
    var el = document.getElementById('aiTutorialModal');
    if (!el || !<?php echo $auto_open ? 'true' : 'false'; ?>) return;
    var flag = 'aiTutorialWarningShown';
    if (!sessionStorage.getItem(flag)) {
        bootstrap.Modal.getOrCreateInstance(el).show();
        sessionStorage.setItem(flag, '1');
    }
});
</script>
    <?php
}

/**
 * Convenience wrapper: build recommendation items from raw grade rows,
 * then render the warning modal. Used by the Student Portal pages.
 * @param array $grades All grade rows for the student
 */
function aiMaybeRenderTutorialWarning(array $grades, $auto_open = true)
{
    $failed = aiFailedSubjects($grades);
    if (empty($failed)) return;

    $grade_level = $_SESSION['student_grade'] ?? '';
    $items = [];
    foreach ($failed as $fs) {
        $items[] = [
            'subject'   => $fs,
            'tutorials' => aiGetTutorials($fs['subject_name'], $grade_level, $fs['term'] ?? ''),
        ];
    }
    aiRenderTutorialWarning($items, $auto_open);
}
?>
