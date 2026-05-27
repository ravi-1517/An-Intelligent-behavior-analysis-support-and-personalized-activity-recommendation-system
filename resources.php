<?php
session_start();
include_once 'database.php';

// Authentication Check
if (!isset($_SESSION['user']) || !in_array($_SESSION['role'], ['Teacher', 'Admin'])) {
    header('Location:./logout.php');
    exit();
}
?>
<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Resource Hub | ABA Teacher Dashboard</title>
    <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="bower_components/font-awesome/css/font-awesome.min.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        /* Specific styles for the Search/Reader functionality */
        .results-container {
            max-height: calc(100vh - 220px);
            overflow-y: auto;
            padding: 0;
            background: #fff;
        }

        .result-card {
            padding: 14px;
            border-bottom: 1px solid #f4f4f4;
            cursor: pointer;
            transition: background 0.2s;
        }

        .result-card:hover {
            background: #f9f9f9;
        }

        .result-card h4 {
            margin: 0 0 5px 0;
            font-size: 15px;
            color: #3c8dbc;
            font-weight: bold;
        }

        .result-card p {
            font-size: 13px;
            color: #666;
            margin-bottom: 5px;
        }

        .result-meta {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 6px 0;
            flex-wrap: wrap;
        }

        .result-insight {
            font-size: 12px;
            color: #555;
            margin-top: 6px;
            line-height: 1.45;
        }

        .quality-badge {
            font-size: 11px;
        }

        .quality-high {
            background: #00a65a !important;
        }

        .quality-medium {
            background: #f39c12 !important;
        }

        .quality-low {
            background: #dd4b39 !important;
        }

        .goal-chip {
            margin-right: 4px;
            margin-top: 4px;
            display: inline-block;
        }

        .category-pill {
            font-size: 11px;
            letter-spacing: 0.2px;
        }

        .category-pill.pending {
            background: #d2d6de !important;
            color: #444 !important;
        }

        .loader-spinner {
            text-align: center;
            padding: 40px;
            color: #3c8dbc;
        }

        .category-list .btn {
            margin-bottom: 5px;
            text-align: left;
        }

        .broad-btn {
            margin-bottom: 8px;
            text-align: left;
            white-space: normal;
            border-radius: 6px;
        }

        .broad-btn.active {
            background: #3c8dbc !important;
            border-color: #367fa9 !important;
            color: #fff !important;
        }

        .broad-help {
            font-size: 12px;
            color: #666;
            margin-top: 6px;
        }

        .focus-tag {
            margin-top: 8px;
            display: inline-block;
        }

        .left-panel {
            position: sticky;
            top: 15px;
        }

        .filter-panel {
            border: 1px solid #eee;
            background: #fafafa;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 10px;
        }

        .result-count {
            font-size: 12px;
            color: #666;
        }

        .search-status {
            font-size: 12px;
            margin-top: 4px;
            clear: both;
        }

        .classification-panel {
            border: 1px solid #dfe8ef;
            background: #f8fbfd;
            border-radius: 6px;
            padding: 12px;
            margin-bottom: 14px;
        }

        .classification-top {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 8px;
        }

        .classification-row {
            margin-top: 6px;
            line-height: 1.6;
        }

        .teacher-plan {
            border: 1px solid #dcecf7;
            background: #f5fbff;
            border-radius: 6px;
            padding: 10px;
            margin-top: 8px;
        }

        .keyword-chip {
            margin-right: 5px;
            margin-bottom: 5px;
            display: inline-block;
        }

        .confidence-text {
            font-size: 12px;
            color: #666;
            font-weight: 600;
        }

        .reader-frame {
            border: 0;
            width: 100%;
            min-height: 70vh;
        }

        .resource-modal .modal-dialog {
            width: 95%;
            max-width: 1200px;
        }

        .resource-modal .modal-body {
            max-height: calc(100vh - 180px);
            overflow-y: auto;
            padding: 20px;
        }

        .resource-modal .extracted-content img {
            max-width: 100%;
            height: auto;
        }
    </style>
</head>

<body class="app-body">
    <div class="app-container">
        <?php include_once 'sidebar.php'; ?>
        <?php include_once 'header.php'; ?>

        <main class="app-main">
            <div class="card">
              <div class="card-header">
                <div style="display: flex; justify-content: space-between; align-items: center; width: 100%;">
                  <div>
                    <h2 class="card-title">Autism Resource Hub</h2>
                    <p class="card-subtitle">AI-Powered Research & Strategy Reader</p>
                  </div>
                  <div style="flex-grow: 1;"></div>
                </div>
              </div>
              <div class="card-body">
                <div style="display: grid; grid-template-columns: 300px 1fr; gap: 20px;">
                    <!-- Sidebar Column -->
                    <div class="resource-sidebar">
                        <div class="card" style="margin-bottom: 20px; box-shadow: none; border: 1px solid var(--border-color);">
                            <div class="card-header" style="padding: 12px 15px;">
                                <h3 style="font-size: 1.1rem; margin:0;">Focus Area</h3>
                            </div>
                            <div class="card-body" style="padding:15px;">
                                <div class="category-list" id="broadCategoryList">
                                    <div class="text-muted" style="padding:10px;">Loading broad categories...</div>
                                </div>
                                <p class="broad-help" id="broadCategoryHelp" style="font-size: 0.85rem; color: var(--text-light); margin-top: 10px;">Select a broad focus area. Results and subcategories will adapt.</p>
                                <span class="label label-primary focus-tag" id="selectedBroadTag" style="display:none; margin-top: 10px; background: var(--primary-color); color: white; padding: 4px 8px; border-radius: 4px; font-size: 0.8rem;"></span>
                            </div>
                        </div>

                        <div class="card" style="box-shadow: none; border: 1px solid var(--border-color);">
                            <div class="card-header" style="padding: 12px 15px;">
                                <h3 style="font-size: 1.1rem; margin:0;">Filters</h3>
                            </div>
                            <div class="card-body" style="padding:15px;">
                                <label for="categoryFilter" style="display:block; margin-bottom:8px; font-weight:500; font-size: 0.9rem;">Subcategory</label>
                                <select id="categoryFilter" class="modern-input" style="width:100%;">
                                    <option value="all">All Subcategories</option>
                                </select>
                            </div>
                        </div>

                        <div class="card" style="box-shadow: none; border: 1px solid var(--border-color); margin-top: 20px; background: #f8fafc;">
                            <div class="card-header" style="padding: 12px 15px; background: #eff6ff; border-bottom: 1px solid #dbeafe;">
                                <h3 style="font-size: 1.05rem; margin:0; color: #1e40af;"><i class="fa fa-info-circle"></i> Support Guide</h3>
                            </div>
                            <div class="card-body" style="padding:15px;">
                                <p style="font-size: 0.85rem; color: #475569; margin-bottom: 12px;">Confused about the 9 support levels? Explore our guide to understand student profiles.</p>
                                <button class="btn-modern" onclick="document.getElementById('supportGuideModal').showModal()" style="width: 100%; font-size: 0.85rem; padding: 8px; background: #3b82f6;">
                                    View Level Guide
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Main Results Column -->
                    <div class="resource-results">
                        <div class="card" style="box-shadow: none; border: 1px solid var(--border-color);">
                            <div class="card-header" style="display: flex; justify-content: space-between; align-items: center; padding: 12px 15px;">
                                <h3 style="font-size: 1.1rem; margin:0;">Search Results</h3>
                                <div class="result-count" id="resultCount" style="font-size: 0.9rem; color: var(--text-light);">0 resources</div>
                            </div>
                            <div class="card-body" style="padding:0;">
                                <div id="searchStatus" class="search-status" style="padding: 8px 15px; border-bottom: 1px solid var(--border-color); font-size: 0.85rem; color: var(--text-light);"></div>
                                <div id="results" class="results-container">
                                    <p class="text-muted text-center" style="padding:40px;">No results yet. Select a focus area.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
              </div>
            </div>
          </main>

        <?php include_once 'footer.php'; ?>
    </div>

    <!-- Resource Reader Dialog -->
    <dialog id="resourceModal" class="modern-dialog" style="max-width: 95vw; width: 1100px;">
        <div class="dialog-header">
            <h3 id="resourceModalTitle">Resource Reader</h3>
            <button type="button" class="btn-icon-only" onclick="document.getElementById('resourceModal').close()" style="border:none; background:transparent;"><i class="fa fa-times"></i></button>
        </div>
        <div class="dialog-body" id="resourceModalBody" style="padding: 20px; max-height: 75vh; overflow-y: auto;">
            <div class="loader-spinner">
                <i class="fa fa-mouse-pointer fa-3x"></i>
                <p style="margin-top:10px;">Select a resource to read it here.</p>
            </div>
        </div>
        <div class="dialog-footer" style="display: flex; justify-content: space-between; align-items: center; width: 100%;">
            <a id="resourceModalVisitBtn" href="#" target="_blank" class="btn-modern" style="background: var(--primary-color); color: white; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; padding: 8px 16px; border-radius: 6px; font-weight: 500;">
                <i class="fa fa-external-link"></i> Visit Source Website
            </a>
            <button type="button" class="btn-outline-secondary" onclick="document.getElementById('resourceModal').close()">Close</button>
        </div>
    </dialog>
    
    <!-- Support Level Guide Modal -->
    <dialog id="supportGuideModal" class="modern-dialog" style="max-width: 900px; width: 90%;">
        <div class="dialog-header" style="background: #eff6ff; border-bottom: 1px solid #dbeafe;">
            <h3 style="color: #1e40af;"><i class="fa fa-map"></i> Support Level Roadmap</h3>
            <button type="button" class="btn-icon-only" onclick="document.getElementById('supportGuideModal').close()" style="border:none; background:transparent;"><i class="fa fa-times"></i></button>
        </div>
        <div class="dialog-body" style="padding: 25px;">
            <p class="text-muted" style="margin-bottom: 20px;">Our system uses 9 levels of support to tailor AI activities. Higher levels indicate a need for more intensive, one-on-one intervention.</p>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
                <!-- High Support -->
                <div style="border: 1px solid #fee2e2; background: #fffcfc; border-radius: 8px; padding: 15px;">
                    <span class="badge-modern" style="background: #ef4444; color: #fff; margin-bottom: 10px;">HIGH SUPPORT (7-9)</span>
                    <h4 style="margin: 5px 0; font-size: 1rem;">Foundational Needs</h4>
                    <p style="font-size: 0.85rem; color: #64748b; line-height: 1.5;">Students at this level require 1-on-1 assistance for most tasks. 
                    <strong>Focus areas:</strong> basic functional communication (PECS/AAC), sensory regulation, safety, and primary hygiene routines.</p>
                    <ul style="font-size: 0.8rem; padding-left: 18px; margin-top: 8px; color: #475569;">
                        <li>Constant supervision</li>
                        <li>High sensory sensitivity</li>
                        <li>Non-verbal or emerging speech</li>
                    </ul>
                </div>

                <!-- Medium Support -->
                <div style="border: 1px solid #fef3c7; background: #fffdfa; border-radius: 8px; padding: 15px;">
                    <span class="badge-modern" style="background: #f59e0b; color: #fff; margin-bottom: 10px;">MEDIUM SUPPORT (4-6)</span>
                    <h4 style="margin: 5px 0; font-size: 1rem;">Structured Learning</h4>
                    <p style="font-size: 0.85rem; color: #64748b; line-height: 1.5;">Requires regular scaffolding and visual supports to navigate the day.
                    <strong>Focus areas:</strong> routine following, basic peer interactions, academic task completion, and self-care independence.</p>
                    <ul style="font-size: 0.8rem; padding-left: 18px; margin-top: 8px; color: #475569;">
                        <li>Visual schedules needed</li>
                        <li>Moderate peer interest</li>
                        <li>Transition support required</li>
                    </ul>
                </div>

                <!-- Low Support -->
                <div style="border: 1px solid #dcfce7; background: #fafffb; border-radius: 8px; padding: 15px;">
                    <span class="badge-modern" style="background: #10b981; color: #fff; margin-bottom: 10px;">LOW SUPPORT (1-3)</span>
                    <h4 style="margin: 5px 0; font-size: 1rem;">Emerging Independence</h4>
                    <p style="font-size: 0.85rem; color: #64748b; line-height: 1.5;">Demonstrates high potential for independence with occasional guidance.
                    <strong>Focus areas:</strong> social nuances, executive functioning, advanced academics, and self-advocacy skills.</p>
                    <ul style="font-size: 0.8rem; padding-left: 18px; margin-top: 8px; color: #475569;">
                        <li>Follows verbal instructions</li>
                        <li>Participates in group work</li>
                        <li>Developing complex friendships</li>
                    </ul>
                </div>
            </div>

            <div class="well" style="margin-top: 25px; background: #f8fafc; border: 1px solid #e2e8f0; font-size: 0.85rem;">
                <strong>Pro Tip:</strong> Support levels are updated automatically based on student assessment data. As a student's score improves (moves toward 1), their support level will naturally decrease.
            </div>
        </div>
        <div class="dialog-footer">
            <button type="button" class="btn-modern" onclick="document.getElementById('supportGuideModal').close()">Got it</button>
        </div>
    </dialog>

    <script src="bower_components/jquery/dist/jquery.min.js"></script>
    <script>
        const apiBase = './api';
        const SEARCH_RESULT_LIMIT = 30;
        const BROAD_FALLBACK_RESULT_LIMIT = 20;
        const CATEGORY_BACKFILL_LIMIT = 18;
        const TARGET_INITIAL_RESULTS = 45;
        const TARGET_RELEVANT_RESULTS = 26;
        const MAX_BROAD_QUERIES = 5;
        const MAX_CATEGORY_QUERIES = 3;
        const MIN_RELEVANCE_METADATA = 0.42;
        const MIN_RELEVANCE_CONTENT = 0.52;
        const QUERY_EXCLUSION_SUFFIX = '-tuition -checkout -cart -register -admissions -athletics -alumni -jobs -"self-paced" -"course catalog" -certificate -credits -site:facebook.com -site:instagram.com -site:x.com -site:twitter.com -site:tiktok.com -site:linkedin.com -site:pinterest.com';
        const resultsEl = document.getElementById('results');
        const resultCountEl = document.getElementById('resultCount');
        const searchStatusEl = document.getElementById('searchStatus');
        const categoryFilterEl = document.getElementById('categoryFilter');
        const broadCategoryListEl = document.getElementById('broadCategoryList');
        const broadCategoryHelpEl = document.getElementById('broadCategoryHelp');
        const selectedBroadTagEl = document.getElementById('selectedBroadTag');
        const resourceModalTitleEl = document.getElementById('resourceModalTitle');
        const resourceModalBodyEl = document.getElementById('resourceModalBody');
        const state = {
            broadCategories: [],
            categories: [],
            results: [],
            resultIndexByLink: {},
            categoryBackfillAttempts: {},
            filter: 'all',
            selectedBroadCategory: null,
            searchVersion: 0,
            isSearching: false
        };

        const TRUSTED_SOURCE_PATTERNS = [
            /\.gov$/i,
            /autismspeaks|cdc\.gov|nih\.gov|ncbi\.nlm\.nih\.gov|aap\.org|who\.int|autisticselfadvocacy/i,
            /springer|wiley|tandfonline|sagepub|sciencedirect|jamanetwork|nejm|nature\.com|frontiersin|cochrane/i
        ];

        const MODERATE_SOURCE_PATTERNS = [
            /\.edu$/i,
            /understood\.org|autismparentingmagazine|readingrockets|edutopia|iris\.peabody/i,
            /nationalautismcenter|autismnavigator|childmind|hhs\.gov/i
        ];

        const LOW_VALUE_SOURCE_PATTERNS = [
            /admissions|alumni|athletics|campus|district|high-school|highschool|middle-school|elementary|football|soccer|basketball/i,
            /real-estate|realtor|jobs|careers|classifieds|newsroom|events/i
        ];

        const BLOCKED_HOST_PATTERNS = [
            /(^|\.)facebook\.com$/i,
            /(^|\.)instagram\.com$/i,
            /(^|\.)x\.com$/i,
            /(^|\.)twitter\.com$/i,
            /(^|\.)tiktok\.com$/i,
            /(^|\.)linkedin\.com$/i,
            /(^|\.)pinterest\.com$/i
        ];

        const GLOBAL_NEGATIVE_TERMS = [
            'admissions', 'athletics', 'alumni', 'campus', 'district', 'real estate', 'school ranking',
            'football', 'basketball', 'jobs', 'vacancies', 'tuition fees', 'loan', 'mortgage'
        ];

        const COMMERCIAL_COURSE_TERMS = [
            'tuition', 'course fee', 'credit hour', 'credits', 'checkout', 'add to cart', 'register now',
            'enroll now', 'payment', 'refund policy', 'self paced online courses', 'certificate available',
            'professional development courses', 'course catalog', 'request transcript', 'registering for any course',
            'request a transcript', 'price', 'fees', 'enrollment', 'buy now', 'subscription'
        ];

        const DOMAIN_CORE_TERMS = [
            'autism', 'autistic', 'asd', 'special education', 'iep', 'communication support', 'visual schedule',
            'behavior intervention', 'self regulation', 'sensory support', 'functional communication', 'aac',
            'occupational therapy', 'speech language', 'task analysis'
        ];

        const LOW_VALUE_TITLE_PATTERNS = [
            /self[\s-]?paced online courses/i,
            /available modules/i,
            /course catalog/i,
            /professional development (courses|certificate)/i,
            /request transcript/i,
            /register for (any )?course/i,
            /admissions|athletics|alumni/i
        ];

        const POSITIVE_INTENT_TERMS = [
            'autism', 'autistic', 'asd', 'special education', 'iep', 'intervention', 'classroom',
            'teacher', 'teaching', 'evidence based', 'visual support', 'communication', 'behavior support',
            'occupational therapy', 'speech therapy', 'structured teaching'
        ];

        const BROAD_ANCHOR_TERMS = {
            getting_started: ['iep', 'baseline', 'progress monitoring', 'autism basics', 'assessment', 'goal'],
            classroom_setup: ['visual schedule', 'routine', 'transition', 'structured teaching', 'sensory', 'task strip'],
            communication_social: ['aac', 'pecs', 'communication', 'peer', 'social skills', 'language'],
            regulation_behavior: ['fba', 'behavior intervention', 'co regulation', 'de escalation', 'self regulation', 'replacement behavior'],
            instruction_independence: ['differentiated instruction', 'task analysis', 'fine motor', 'handwriting', 'family collaboration', 'independence']
        };

        const BROAD_NEGATIVE_TERMS = {
            classroom_setup: ['admissions', 'campus', 'high school', 'district calendar', 'school news'],
            communication_social: ['social media', 'marketing', 'brand story'],
            regulation_behavior: ['police', 'crime', 'insurance claim'],
            instruction_independence: ['college admission', 'tuition', 'exam ranking']
        };

        const CATEGORY_IEP_GOALS = {
            autism_basics: ['Student profile understanding', 'Strength-based planning'],
            assessment_iep_planning: ['Measurable IEP goals', 'Progress monitoring', 'Baseline tracking'],
            visual_supports_routines: ['Independent transitions', 'Routine following', 'Visual comprehension'],
            sensory_friendly_environment: ['Sensory regulation', 'Classroom engagement'],
            daily_living_transition: ['Daily living independence', 'Self-care routines'],
            communication_aac: ['Functional communication', 'AAC use', 'Requesting support'],
            social_play_peer_support: ['Peer interaction', 'Turn taking', 'Social communication'],
            behavior_function_support: ['Behavior replacement skills', 'Function-based support'],
            emotional_self_regulation: ['Self-regulation', 'Coping strategy use'],
            academic_adaptations: ['Academic access', 'Task completion', 'Generalization'],
            motor_handwriting: ['Fine motor development', 'Handwriting readiness'],
            family_team_collaboration: ['Home-school consistency', 'Team-based intervention']
        };

        const CATEGORY_TEACHER_PLAYBOOK = {
            communication_aac: {
                audience: 'Speech and classroom teachers',
                goal: 'Increase functional communication in daily routines',
                time: '10-15 minutes per routine',
                materials: 'AAC board/device, core word list, prompt plan',
                steps: ['Model target words during routine', 'Prompt once, then wait', 'Reinforce independent attempts'],
                tomorrow: 'Use one AAC target phrase in arrival, snack, and transition.'
            },
            visual_supports_routines: {
                audience: 'Classroom teachers and aides',
                goal: 'Improve transitions and reduce uncertainty',
                time: '5-10 minutes setup + daily use',
                materials: 'Visual schedule, first-then card, timer',
                steps: ['Preview schedule with student', 'Use first-then before task change', 'Fade prompts gradually'],
                tomorrow: 'Add a first-then card before the hardest transition.'
            },
            behavior_function_support: {
                audience: 'Teachers, behavior support staff',
                goal: 'Replace challenging behavior with functional skills',
                time: '15 minutes planning + ongoing implementation',
                materials: 'ABC sheet, replacement behavior script, reinforcement menu',
                steps: ['Identify likely behavior function', 'Teach one replacement response', 'Reinforce immediately and consistently'],
                tomorrow: 'Teach one replacement phrase: "I need a break."'
            },
            motor_handwriting: {
                audience: 'Teachers and OT collaboration teams',
                goal: 'Increase motor readiness for classroom tasks',
                time: '10 minutes warm-up',
                materials: 'Fine-motor tools, pencil grip, tracing sheet',
                steps: ['Start with hand-strength warm-up', 'Use short handwriting drills', 'Adjust posture and tool support'],
                tomorrow: 'Run a 10-minute fine-motor warm-up before writing block.'
            }
        };

        function clamp(value, minValue, maxValue) {
            return Math.max(minValue, Math.min(maxValue, value));
        }

        function uniqueList(values) {
            const out = [];
            const seen = {};
            (Array.isArray(values) ? values : []).forEach((value) => {
                const normalized = String(value || '').trim();
                if (!normalized) {
                    return;
                }
                const key = normalized.toLowerCase();
                if (seen[key]) {
                    return;
                }
                seen[key] = true;
                out.push(normalized);
            });
            return out;
        }

        function sourceHostRaw(link) {
            try {
                return new URL(link).host.toLowerCase();
            } catch (error) {
                return '';
            }
        }

        function isBlockedHost(link) {
            const host = sourceHostRaw(link).replace(/^www\./, '');
            if (!host) {
                return false;
            }
            return BLOCKED_HOST_PATTERNS.some(pattern => pattern.test(host));
        }

        function normalizedText(value) {
            return String(value || '')
                .toLowerCase()
                .replace(/[^a-z0-9\s]/g, ' ')
                .replace(/\s+/g, ' ')
                .trim();
        }

        function countTermHits(text, terms) {
            let hits = 0;
            const safeText = normalizedText(text);
            (Array.isArray(terms) ? terms : []).forEach((term) => {
                const normalized = normalizedText(term);
                if (!normalized) {
                    return;
                }
                if (safeText.includes(normalized)) {
                    hits += 1;
                }
            });
            return hits;
        }

        function wordCount(text) {
            const normalized = normalizedText(text);
            if (!normalized) {
                return 0;
            }
            return normalized.split(' ').filter(Boolean).length;
        }

        function sourceQualityForHost(link) {
            const host = sourceHostRaw(link);
            const source = `${host} ${String(link || '').toLowerCase()}`;

            if (!host) {
                return {
                    label: 'Unknown source',
                    score: 0.35,
                    className: 'quality-low'
                };
            }

            if (TRUSTED_SOURCE_PATTERNS.some(pattern => pattern.test(source))) {
                return {
                    label: 'Evidence source',
                    score: 0.95,
                    className: 'quality-high'
                };
            }

            if (MODERATE_SOURCE_PATTERNS.some(pattern => pattern.test(source))) {
                return {
                    label: 'Practice source',
                    score: 0.72,
                    className: 'quality-medium'
                };
            }

            if (LOW_VALUE_SOURCE_PATTERNS.some(pattern => pattern.test(source))) {
                return {
                    label: 'Low relevance source',
                    score: 0.15,
                    className: 'quality-low'
                };
            }

            return {
                label: 'General web source',
                score: 0.45,
                className: 'quality-medium'
            };
        }

        function broadAnchorTerms(broadId) {
            return BROAD_ANCHOR_TERMS[broadId] || [];
        }

        function broadNegativeTerms(broadId) {
            return BROAD_NEGATIVE_TERMS[broadId] || [];
        }

        function getIepGoalsForCategory(categoryId) {
            return uniqueList(CATEGORY_IEP_GOALS[categoryId] || []);
        }

        function getTeacherGuide(categoryId, broadLabel, categoryLabel) {
            const selected = CATEGORY_TEACHER_PLAYBOOK[categoryId] || null;
            if (selected) {
                return selected;
            }
            return {
                audience: 'Classroom teachers',
                goal: categoryLabel ? `Apply ${categoryLabel.toLowerCase()} in class routines` : 'Apply strategy in class routines',
                time: '10-20 minutes',
                materials: 'Visuals, cue cards, progress notes',
                steps: ['Identify one student need', 'Implement one strategy consistently', 'Track response and adjust'],
                tomorrow: `Apply one ${broadLabel ? broadLabel.toLowerCase() : 'targeted'} strategy in first lesson block.`
            };
        }

        function hasLowValueTitleSignal(title, snippet) {
            const text = `${title || ''} ${snippet || ''}`;
            return LOW_VALUE_TITLE_PATTERNS.some(pattern => pattern.test(text));
        }

        function domainSignalDetails(text, broadId) {
            const anchorHits = countTermHits(text, broadAnchorTerms(broadId));
            const coreHits = countTermHits(text, DOMAIN_CORE_TERMS);
            return {
                anchorHits,
                coreHits,
                totalHits: anchorHits + coreHits
            };
        }

        function hasCommercialPricingSignal(text) {
            return /\$\s?\d+|\b\d+\s*(credit|credits|ceu|ceus)\b|\btuition\b|\bfee\b|\bpayment\b/i.test(String(text || ''));
        }

        function hardExclusionReason(item, phase = 'metadata') {
            const broad = selectedBroadCategoryObject();
            const broadId = broad?.id || '';
            const title = String(item?.title || '');
            const snippet = String(item?.snippet || '');
            const content = String(item?.extracted_text || '');
            const text = phase === 'content' ? `${title} ${snippet} ${content}` : `${title} ${snippet}`;

            if (isBlockedHost(item?.link || '')) {
                return 'Social media sources are excluded from Resource Hub.';
            }

            const domain = domainSignalDetails(text, broadId);
            const commercialHits = countTermHits(text, COMMERCIAL_COURSE_TERMS);
            const lowValueTitle = hasLowValueTitleSignal(title, snippet);
            const pricingSignal = hasCommercialPricingSignal(text);

            const commercialCatalog = commercialHits >= 3 ||
                (commercialHits >= 2 && pricingSignal) ||
                (lowValueTitle && commercialHits >= 1);
            if (commercialCatalog) {
                return 'Commercial course catalog or transactional page.';
            }

            if (phase === 'content') {
                const contentWords = wordCount(content);
                if (contentWords < 80) {
                    return 'Insufficient readable teaching content.';
                }
                if (domain.totalHits === 0 && commercialHits >= 1) {
                    return 'No autism classroom teaching signal detected.';
                }
            }

            return '';
        }

        function computeRelevanceScore(item, phase = 'metadata') {
            const broad = selectedBroadCategoryObject();
            const broadId = broad?.id || '';
            const title = String(item.title || '');
            const snippet = String(item.snippet || '');
            const content = String(item.extracted_text || '');
            const text = phase === 'content' ? `${title} ${snippet} ${content}` : `${title} ${snippet}`;

            const anchors = broadAnchorTerms(broadId);
            const negatives = [...GLOBAL_NEGATIVE_TERMS, ...broadNegativeTerms(broadId)];
            const anchorHits = countTermHits(text, anchors);
            const coreHits = countTermHits(text, DOMAIN_CORE_TERMS);
            const positiveHits = countTermHits(text, POSITIVE_INTENT_TERMS);
            const negativeHits = countTermHits(text, negatives);
            const commercialHits = countTermHits(text, COMMERCIAL_COURSE_TERMS);
            const confidence = Number(item.classification?.confidence || 0);
            const sourceScore = Number(item.source_quality?.score || 0.45);
            const keywordHits = countTermHits(text, item.classification?.keywords || []);
            const lowValueTitle = hasLowValueTitleSignal(title, snippet);
            const contentWords = wordCount(content);
            const hasDomainSignal = (anchorHits + coreHits) > 0;

            const anchorScore = clamp(anchorHits / 4, 0, 1);
            const coreScore = clamp(coreHits / 5, 0, 1);
            const intentScore = clamp(positiveHits / 6, 0, 1);
            const keywordScore = clamp(keywordHits / 4, 0, 1);
            const depthScore = phase === 'content' ? clamp((contentWords - 80) / 320, 0, 1) : 0;
            const penalty = clamp(
                (negativeHits * 0.11) +
                (commercialHits * 0.16) +
                (lowValueTitle ? 0.22 : 0) +
                (!hasDomainSignal ? 0.24 : 0) +
                (phase === 'content' && contentWords < 80 ? 0.22 : 0) +
                (sourceScore < 0.2 ? 0.08 : 0),
                0,
                0.9
            );

            const score = clamp(
                (0.28 * anchorScore) +
                (0.20 * coreScore) +
                (0.14 * intentScore) +
                (0.16 * sourceScore) +
                (0.14 * confidence) +
                (0.04 * keywordScore) +
                (0.04 * depthScore) -
                penalty,
                0,
                1
            );

            return {
                score: Number(score.toFixed(4)),
                anchor_hits: anchorHits,
                core_hits: coreHits,
                negative_hits: negativeHits,
                commercial_hits: commercialHits,
                low_value_title: lowValueTitle,
                content_words: contentWords
            };
        }

        function enrichResult(item, phase = 'metadata') {
            if (!item || !item.classification) {
                return;
            }

            if (!item.source_quality) {
                item.source_quality = sourceQualityForHost(item.link || '');
            }

            const categoryId = item.classification?.primary_category?.id || '';
            const categoryLabel = item.classification?.primary_category?.label || 'Uncategorized';
            const broad = selectedBroadCategoryObject();
            const broadLabel = broad?.label || '';

            item.iep_goals = getIepGoalsForCategory(categoryId);
            item.teacher_guide = getTeacherGuide(categoryId, broadLabel, categoryLabel);

            const summary = String(item.classification?.summary || '').trim();
            const topKeyword = Array.isArray(item.classification?.keywords) ? (item.classification.keywords[0] || '') : '';
            const tomorrow = item.teacher_guide?.tomorrow || 'Apply one strategy and monitor response.';
            item.teacher_action = topKeyword
                ? `${tomorrow} Start with focus term: ${topKeyword}.`
                : (summary || tomorrow);

            const relevance = computeRelevanceScore(item, phase);
            if (phase === 'content') {
                item.relevance_content = relevance.score;
                item.relevance_content_details = relevance;
            } else {
                item.relevance_meta = relevance.score;
                item.relevance_meta_details = relevance;
            }

            const hardReason = hardExclusionReason(item, phase);
            const hasContentScore = Number(item.relevance_content || 0) > 0;
            const finalScore = hasContentScore
                ? ((Number(item.relevance_meta || 0) * 0.35) + (Number(item.relevance_content || 0) * 0.65))
                : Number(item.relevance_meta || 0);
            item.relevance_score = Number(finalScore.toFixed(4));
            const minimum = hasContentScore ? MIN_RELEVANCE_CONTENT : MIN_RELEVANCE_METADATA;
            item.is_relevant = hardReason ? false : (item.relevance_score >= minimum);
            item.relevance_reason = item.is_relevant
                ? ''
                : (hardReason || 'Low domain relevance for the selected focus area.');
        }

        function relevantResultCount() {
            return state.results.filter(item => item && item.is_relevant !== false).length;
        }

        function escapeHtml(value) {
            const str = String(value ?? '');
            return str
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function htmlToPlainText(html) {
            const temp = document.createElement('div');
            temp.innerHTML = html || '';
            return (temp.textContent || temp.innerText || '').replace(/\s+/g, ' ').trim();
        }

        function confidencePercent(confidence) {
            return `${Math.round((Number(confidence) || 0) * 100)}%`;
        }

        function setSearchStatus(message, type = 'muted') {
            if (!searchStatusEl) {
                return;
            }
            searchStatusEl.className = 'search-status';
            if (type === 'success') {
                searchStatusEl.classList.add('text-success');
            } else if (type === 'warning') {
                searchStatusEl.classList.add('text-warning');
            } else if (type === 'danger') {
                searchStatusEl.classList.add('text-danger');
            } else if (type === 'info') {
                searchStatusEl.classList.add('text-info');
            } else {
                searchStatusEl.classList.add('text-muted');
            }
            
            // Show a small spinner for active search/precision phases
            const isActive = /searching|precision|analyzing|running/i.test(message || '');
            if (isActive) {
                searchStatusEl.innerHTML = `<i class="fa fa-refresh fa-spin" style="margin-right:8px; opacity: 0.7;"></i> ${escapeHtml(message)}`;
            } else {
                searchStatusEl.textContent = message || '';
            }
        }

        function normalizeQuery(value) {
            return String(value || '').replace(/\s+/g, ' ').trim();
        }

        function uniqueQueries(values) {
            const out = [];
            const seen = {};
            (Array.isArray(values) ? values : []).forEach((raw) => {
                const query = normalizeQuery(raw);
                if (!query) {
                    return;
                }
                const key = query.toLowerCase();
                if (seen[key]) {
                    return;
                }
                seen[key] = true;
                out.push(query);
            });
            return out;
        }

        function buildBroadQueryPlan(broad) {
            const fallback = Array.isArray(broad?.fallback_queries) ? broad.fallback_queries : [];
            const anchorTerms = broadAnchorTerms(broad?.id || '').slice(0, 4).join(' ');
            return uniqueQueries([
                broad?.search_query || '',
                ...fallback,
                `${broad?.label || ''} autism teacher resources`,
                `${broad?.label || ''} evidence based autism classroom strategies ${anchorTerms}`.trim()
            ]).slice(0, MAX_BROAD_QUERIES);
        }

        function withQueryExclusions(query) {
            const normalized = normalizeQuery(query);
            if (!normalized || !QUERY_EXCLUSION_SUFFIX) {
                return normalized;
            }
            if (/\-tuition|\-checkout|\-cart|\-register/i.test(normalized)) {
                return normalized;
            }
            return `${normalized} ${QUERY_EXCLUSION_SUFFIX}`.trim();
        }

        function buildCategoryQueryPlan(category, broad) {
            const categoryQueries = Array.isArray(category?.search_queries) ? category.search_queries : [];
            return uniqueQueries([
                ...categoryQueries,
                `${category?.label || ''} autism classroom strategies`,
                `${category?.label || ''} practical guide for teachers autism`,
                `${broad?.label || ''} ${category?.label || ''} autism`
            ]).slice(0, 5);
        }

        function setLoadingState(message) {
            resultsEl.innerHTML = `<div class="loader-spinner"><i class="fa fa-refresh fa-spin fa-2x"></i><p>${escapeHtml(message)}</p></div>`;
            if (resultCountEl) {
                resultCountEl.textContent = 'Searching...';
            }
        }

        async function loadBroadCategories() {
            try {
                const res = await fetch(`${apiBase}/classify.php?action=broad_categories`);
                const data = await res.json();
                if (!res.ok || data.error || !Array.isArray(data.broad_categories)) {
                    broadCategoryListEl.innerHTML = '<div class="alert alert-warning" style="margin:0;">Unable to load broad categories.</div>';
                    return;
                }

                state.broadCategories = data.broad_categories;
                renderBroadFocusButtons();

                if (state.broadCategories.length > 0) {
                    await selectBroadCategory(state.broadCategories[0].id);
                } else {
                    setSearchStatus('No broad focus areas are configured.', 'warning');
                }
            } catch (error) {
                broadCategoryListEl.innerHTML = '<div class="alert alert-warning" style="margin:0;">Failed to load broad categories.</div>';
            }
        }

        function renderBroadFocusButtons() {
            broadCategoryListEl.innerHTML = '';
            state.broadCategories.forEach((broad) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'btn-modern broad-btn' + (broad.id === state.selectedBroadCategory ? ' active' : '');
                btn.style.width = '100%';
                btn.style.marginBottom = '8px';
                btn.style.textAlign = 'left';
                btn.style.display = 'flex';
                btn.style.alignItems = 'center';
                btn.style.gap = '10px';
                btn.style.padding = '10px 15px';
                btn.dataset.broadId = broad.id;
                btn.innerHTML = `<i class="fa ${escapeHtml(broad.icon || 'fa-book')}"></i> ${escapeHtml(broad.label)}`;
                btn.addEventListener('click', () => selectBroadCategory(broad.id));
                broadCategoryListEl.appendChild(btn);
            });
        }

        function selectedBroadCategoryObject() {
            if (!state.selectedBroadCategory) {
                return null;
            }
            return state.broadCategories.find(b => b.id === state.selectedBroadCategory) || null;
        }

        function findCategoryById(categoryId) {
            return state.categories.find(item => item.id === categoryId) || null;
        }

        async function selectBroadCategory(broadId) {
            state.selectedBroadCategory = broadId;
            state.filter = 'all';
            document.getElementById('resourceModal').close();

            const selected = selectedBroadCategoryObject();

            broadCategoryListEl.querySelectorAll('.broad-btn').forEach(btn => {
                btn.classList.toggle('active', btn.dataset.broadId === broadId);
                // Also update the modern active class if present
                if (btn.dataset.broadId === broadId) {
                  btn.style.backgroundColor = 'var(--primary-color)';
                  btn.style.color = 'white';
                } else {
                  btn.style.backgroundColor = 'transparent';
                  btn.style.color = 'var(--text-primary)';
                }
            });

            if (selected) {
                selectedBroadTagEl.style.display = 'inline-block';
                selectedBroadTagEl.textContent = `Focus: ${selected.label}`;
                broadCategoryHelpEl.textContent = selected.description || 'Search and NLP categories are now scoped to this focus.';
                await loadNlpCategories(broadId);
                await searchBroadCategory(selected);
            } else {
                selectedBroadTagEl.style.display = 'none';
                broadCategoryHelpEl.textContent = 'Select a broad focus area first. Search and NLP subcategories will adapt to that focus.';
                await loadNlpCategories(null);
                resultsEl.innerHTML = '<p class="text-center text-muted" style="padding:20px;">No results yet. Select a focus area.</p>';
                if (resultCountEl) {
                    resultCountEl.textContent = '0 resources';
                }
            }
        }

        async function loadNlpCategories(broadCategoryId) {
            try {
                const url = new URL(`${apiBase}/classify.php`, window.location.href);
                url.searchParams.set('action', 'categories');
                if (broadCategoryId) {
                    url.searchParams.set('broad_category', broadCategoryId);
                }
                const res = await fetch(url.toString());
                const data = await res.json();
                if (!res.ok || data.error || !Array.isArray(data.categories)) {
                    state.categories = [];
                    renderCategoryFilterOptions();
                    return;
                }
                state.categories = data.categories;
                renderCategoryFilterOptions();
            } catch (error) {
                state.categories = [];
                renderCategoryFilterOptions();
            }
        }

        function renderCategoryFilterOptions() {
            if (
                state.filter !== 'all' &&
                state.filter !== 'uncategorized' &&
                !state.categories.some(cat => cat.id === state.filter)
            ) {
                state.filter = 'all';
            }
            const selected = state.filter;
            const broad = selectedBroadCategoryObject();
            const label = broad ? `All ${broad.label} Subcategories` : 'All NLP Subcategories';
            categoryFilterEl.innerHTML = `<option value="all">${escapeHtml(label)}</option>`;
            state.categories.forEach(cat => {
                categoryFilterEl.insertAdjacentHTML(
                    'beforeend',
                    `<option value="${escapeHtml(cat.id)}">${escapeHtml(cat.label)}</option>`
                );
            });
            categoryFilterEl.insertAdjacentHTML('beforeend', '<option value="uncategorized">Uncategorized</option>');
            categoryFilterEl.value = selected;
        }

        function categoryBadgeClass(classification) {
            if (!classification) {
                return 'label-default';
            }
            if (classification.confidence_level === 'high') {
                return 'label-primary';
            }
            if (classification.confidence_level === 'medium') {
                return 'label-info';
            }
            return 'label-warning';
        }

        function relevanceBadge(item) {
            const score = Number(item?.relevance_score || 0);
            if (score >= 0.7) {
                return {
                    label: 'Highly relevant',
                    className: 'label-success'
                };
            }
            if (score >= 0.48) {
                return {
                    label: 'Relevant',
                    className: 'label-info'
                };
            }
            return {
                label: 'Low relevance',
                className: 'label-default'
            };
        }

        function renderCard(item, index) {
            const div = document.createElement('div');
            div.className = 'result-card';
            div.dataset.index = String(index);
            div.dataset.categoryId = item.classification?.primary_category?.id || 'uncategorized';
            div.dataset.relevant = item.is_relevant === false ? '0' : '1';
            const badgeClass = categoryBadgeClass(item.classification);
            const badgeLabel = item.classification?.primary_category?.label || 'Analyzing Strategy...';
            const confidenceLabel = item.classification ? confidencePercent(item.classification.confidence) : '';
            const quality = item.source_quality || sourceQualityForHost(item.link || '');
            const relevance = relevanceBadge(item);
            const iepGoals = Array.isArray(item.iep_goals) ? item.iep_goals.slice(0, 2) : [];
            const goalChipsHtml = iepGoals.map(goal => `<span class="label label-default goal-chip">${escapeHtml(goal)}</span>`).join('');
            const teacherGuide = item.teacher_guide || null;
            const quickAction = teacherGuide?.tomorrow || item.teacher_action || '';
            const whoFor = teacherGuide?.audience || 'Classroom teachers';
            const instructionGoal = teacherGuide?.goal || 'Apply strategy to student need';
            const timeNeeded = teacherGuide?.time || '10-20 minutes';
            const materials = teacherGuide?.materials || 'Teacher-selected materials';

            div.innerHTML = `
                <h4>${escapeHtml(item.title || 'Untitled')}</h4>
                <p>${escapeHtml(item.snippet || 'No description available.')}</p>
                <div class="result-meta">
                    <span class="label category-pill ${item.classification ? badgeClass : 'pending'}">${escapeHtml(badgeLabel)}</span>
                    <span class="label quality-badge ${escapeHtml(quality.className || 'quality-medium')}">${escapeHtml(quality.label || 'Source')}</span>
                    <span class="label ${escapeHtml(relevance.className)}">${escapeHtml(relevance.label)}</span>
                </div>
                <div>${goalChipsHtml}</div>
                <div class="result-insight">
                    <div><strong>Who for:</strong> ${escapeHtml(whoFor)}</div>
                    <div><strong>Goal:</strong> ${escapeHtml(instructionGoal)}</div>
                    <div><strong>Time:</strong> ${escapeHtml(timeNeeded)}</div>
                    <div><strong>Materials:</strong> ${escapeHtml(materials)}</div>
                    <div><strong>Use tomorrow:</strong> ${escapeHtml(quickAction || 'Open and review for practical strategies.')}</div>
                </div>
                <small class="text-muted"><i class="fa fa-link"></i> ${escapeHtml(item.formattedUrl || '')}</small>
            `;

            div.addEventListener('click', () => openResource(index));
            return div;
        }

        function renderResults(items) {
            resultsEl.innerHTML = '';
            if (!Array.isArray(items) || items.length === 0) {
                resultsEl.innerHTML = '<p class="text-center text-muted" style="padding:20px;">No results found.</p>';
                if (resultCountEl) {
                    resultCountEl.textContent = '0 resources';
                }
                return;
            }
            const rankedIndexes = items.map((item, index) => ({
                index,
                score: Number(item?.relevance_score || 0),
                quality: Number(item?.source_quality?.score || 0)
            }));
            if (!state.isSearching) {
                rankedIndexes.sort((a, b) => {
                    if (b.score !== a.score) {
                        return b.score - a.score;
                    }
                    return b.quality - a.quality;
                });
            }

            rankedIndexes.forEach((row) => {
                const card = renderCard(items[row.index], row.index);
                if (card) {
                    resultsEl.appendChild(card);
                }
            });
            applyFilter();
        }

        function refreshCard(index) {
            const existing = resultsEl.querySelector(`.result-card[data-index="${index}"]`);
            if (!existing || !state.results[index]) {
                return;
            }
            const replacement = renderCard(state.results[index], index);
            existing.replaceWith(replacement);
        }

        function applyFilter() {
            const cards = resultsEl.querySelectorAll('.result-card');
            let visibleCount = 0;
            let hiddenLowRelevance = 0;
            cards.forEach(card => {
                const categoryId = card.dataset.categoryId || 'uncategorized';
                const relevant = card.dataset.relevant !== '0';
                const categoryMatch = state.filter === 'all' || categoryId === state.filter;
                const shouldShow = relevant && categoryMatch;
                card.style.display = shouldShow ? '' : 'none';
                if (shouldShow) {
                    visibleCount++;
                } else if (!relevant) {
                    hiddenLowRelevance++;
                }
            });

            const existingEmptyState = resultsEl.querySelector('.filter-empty-state');
            if (existingEmptyState) {
                existingEmptyState.remove();
            }
            if (!state.isSearching && cards.length > 0 && visibleCount === 0) {
                const category = findCategoryById(state.filter);
                const label = category ? category.label : 'this category';
                const emptyState = document.createElement('div');
                emptyState.className = 'filter-empty-state text-muted text-center';
                emptyState.innerHTML = `<p style="padding:20px;">No high-relevance results are currently tagged as ${escapeHtml(label)}.</p>`;
                resultsEl.appendChild(emptyState);
            }

            if (resultCountEl) {
                resultCountEl.textContent = `${visibleCount} resource${visibleCount === 1 ? '' : 's'}`;
            }
            if (
                !state.isSearching &&
                hiddenLowRelevance > 0 &&
                visibleCount > 0 &&
                !/searching|running precision/i.test(String(searchStatusEl?.textContent || ''))
            ) {
                setSearchStatus(`Filtered out ${hiddenLowRelevance} low-relevance result${hiddenLowRelevance === 1 ? '' : 's'}.`, 'info');
            }
            return visibleCount;
        }

        function updateResultClassification(index, classification, phase = 'metadata', refreshUi = true) {
            if (!state.results[index]) {
                return;
            }
            state.results[index].classification = classification;
            enrichResult(state.results[index], phase);
            if (refreshUi) {
                refreshCard(index);
                applyFilter();
            }
        }

        async function classifyPayload(payload) {
            try {
                const requestPayload = Object.assign({}, payload, {
                    engine: 'python'
                });
                const res = await fetch(`${apiBase}/classify_model.php`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(requestPayload)
                });
                const data = await res.json();
                if (!res.ok || data.error) {
                    return null;
                }
                return data;
            } catch (error) {
                return null;
            }
        }

        async function classifyIndices(indices, searchVersion) {
            const broadCategory = state.selectedBroadCategory;
            const pendingUpdates = [];
            for (let i = 0; i < indices.length; i++) {
                if (searchVersion !== state.searchVersion) {
                    return false;
                }
                const index = indices[i];
                const item = state.results[index];
                if (!item || item.classification) {
                    continue;
                }
                const classification = await classifyPayload({
                    title: item.title || '',
                    snippet: item.snippet || '',
                    text: `${item.title || ''}. ${item.snippet || ''}`,
                    broad_category: broadCategory,
                    mode: 'preview'
                });
                if (searchVersion !== state.searchVersion) {
                    return false;
                }
                if (classification) {
                    pendingUpdates.push({
                        index,
                        classification
                    });
                }
            }
            if (searchVersion !== state.searchVersion) {
                return false;
            }
            pendingUpdates.forEach((entry) => {
                updateResultClassification(entry.index, entry.classification, 'metadata', false);
            });
            if (pendingUpdates.length > 0) {
                renderResults(state.results);
            }
            return true;
        }

        async function fetchSearchItems(query, limit) {
            const normalized = withQueryExclusions(query);
            if (!normalized) {
                return [];
            }

            const searchUrl = `${apiBase}/search.php?q=${encodeURIComponent(normalized)}&limit=${Math.max(1, Number(limit) || 10)}&start=1`;
            const res = await fetch(searchUrl);
            const data = await res.json();
            if (!res.ok || data.error) {
                if (res.status === 429 || (data.details && data.details === 429)) {
                    throw new Error('QUOTA_EXCEEDED');
                }
                throw new Error(data.error || 'Search failed');
            }
            if (!Array.isArray(data.items)) {
                return [];
            }
            return data.items;
        }

        function mergeSearchItems(items) {
            const newIndices = [];
            (Array.isArray(items) ? items : []).forEach((item) => {
                const link = String(item?.link || '').trim();
                if (!link) {
                    return;
                }
                if (isBlockedHost(link)) {
                    return;
                }
                if (Object.prototype.hasOwnProperty.call(state.resultIndexByLink, link)) {
                    return;
                }
                const index = state.results.length;
                const sourceQuality = sourceQualityForHost(link);
                const draftItem = {
                    ...item,
                    classification: null,
                    source_quality: sourceQuality,
                    relevance_meta: 0,
                    relevance_content: 0,
                    relevance_score: 0,
                    is_relevant: true,
                    iep_goals: [],
                    teacher_guide: null,
                    teacher_action: ''
                };
                const preScore = computeRelevanceScore(draftItem, 'metadata');
                draftItem.relevance_meta = preScore.score;
                draftItem.relevance_score = preScore.score;
                const preHardReason = hardExclusionReason(draftItem, 'metadata');
                if (preHardReason) {
                    draftItem.is_relevant = false;
                    draftItem.relevance_reason = preHardReason;
                } else if (preScore.score < 0.16 && sourceQuality.score <= 0.2) {
                    draftItem.is_relevant = false;
                    draftItem.relevance_reason = 'Low relevance at metadata stage.';
                }
                state.results.push({
                    ...draftItem
                });
                state.resultIndexByLink[link] = index;
                newIndices.push(index);
            });
            return newIndices;
        }

        function getCategoryCoverageCounts() {
            const counts = {};
            state.categories.forEach((category) => {
                counts[category.id] = 0;
            });
            counts.uncategorized = 0;

            state.results.forEach((item) => {
                if (!item || item.is_relevant === false) {
                    return;
                }
                const categoryId = item.classification?.primary_category?.id || 'uncategorized';
                counts[categoryId] = (counts[categoryId] || 0) + 1;
            });
            return counts;
        }

        async function backfillCategory(category, searchVersion, trigger) {
            if (searchVersion !== state.searchVersion) {
                return false;
            }

            const broad = selectedBroadCategoryObject();
            if (!broad || !category) {
                return false;
            }

            const key = `${broad.id}::${category.id}`;
            const attempts = state.categoryBackfillAttempts[key] || 0;
            const maxAttempts = trigger === 'manual' ? 2 : 1;
            if (attempts >= maxAttempts) {
                return false;
            }
            state.categoryBackfillAttempts[key] = attempts + 1;

            const queryPlan = buildCategoryQueryPlan(category, broad).slice(0, MAX_CATEGORY_QUERIES);
            if (queryPlan.length === 0) {
                return false;
            }

            for (let i = 0; i < queryPlan.length; i++) {
                if (searchVersion !== state.searchVersion) {
                    return false;
                }

                setSearchStatus(`Finding more "${category.label}" resources (${i + 1}/${queryPlan.length})...`, 'info');
                try {
                    const items = await fetchSearchItems(queryPlan[i], CATEGORY_BACKFILL_LIMIT);
                    if (searchVersion !== state.searchVersion) {
                        return false;
                    }
                    const newIndices = mergeSearchItems(items);
                    if (newIndices.length === 0) {
                        continue;
                    }
                    const completed = await classifyIndices(newIndices, searchVersion);
                    if (!completed) {
                        return false;
                    }

                    const coverage = getCategoryCoverageCounts();
                    if ((coverage[category.id] || 0) > 0) {
                        setSearchStatus(`Added targeted results for "${category.label}".`, 'success');
                        return true;
                    }
                } catch (error) {
                    // Continue to next targeted query.
                }
            }

            if (trigger === 'manual') {
                setSearchStatus(`No additional results were found for "${category.label}" yet.`, 'warning');
            }
            return false;
        }

        async function ensureAllCategoriesHaveResults(searchVersion) {
            for (let i = 0; i < state.categories.length; i++) {
                if (searchVersion !== state.searchVersion) {
                    return;
                }

                const category = state.categories[i];
                const coverage = getCategoryCoverageCounts();
                if ((coverage[category.id] || 0) > 0) {
                    continue;
                }
                await backfillCategory(category, searchVersion, 'auto');
            }
        }

        async function ensureSelectedCategoryResults(searchVersion) {
            if (searchVersion !== state.searchVersion) {
                return;
            }
            if (state.filter === 'all' || state.filter === 'uncategorized') {
                return;
            }

            const category = findCategoryById(state.filter);
            if (!category) {
                return;
            }
            const coverage = getCategoryCoverageCounts();
            if ((coverage[category.id] || 0) > 0) {
                return;
            }

            await backfillCategory(category, searchVersion, 'manual');
            applyFilter();
        }

        async function searchBroadCategory(selectedBroad) {
            state.searchVersion += 1;
            const currentSearchVersion = state.searchVersion;
            state.results = [];
            state.resultIndexByLink = {};
            state.categoryBackfillAttempts = {};
            state.isSearching = true;

            setLoadingState('Searching...');
            setSearchStatus(`Starting search for "${selectedBroad.label}"...`, 'info');

            const queryPlan = buildBroadQueryPlan(selectedBroad);
            if (queryPlan.length === 0) {
                resultsEl.innerHTML = '<div class="alert alert-warning">No search query is configured for this focus area.</div>';
                if (resultCountEl) {
                    resultCountEl.textContent = '0 resources';
                }
                setSearchStatus('Search configuration is incomplete for this focus area.', 'warning');
                if (currentSearchVersion === state.searchVersion) {
                    state.isSearching = false;
                }
                return;
            }

            for (let i = 0; i < queryPlan.length; i++) {
                if (currentSearchVersion !== state.searchVersion) {
                    return;
                }

                const perQueryLimit = i === 0 ? SEARCH_RESULT_LIMIT : BROAD_FALLBACK_RESULT_LIMIT;
                setSearchStatus(`Searching "${selectedBroad.label}" resources (${i + 1}/${queryPlan.length})...`, 'info');
                try {
                    const items = await fetchSearchItems(queryPlan[i], perQueryLimit);
                    if (currentSearchVersion !== state.searchVersion) {
                        return;
                    }
                    const newIndices = mergeSearchItems(items);
                    if (newIndices.length > 0) {
                        const completed = await classifyIndices(newIndices, currentSearchVersion);
                        if (!completed) {
                            return;
                        }
                    }
                } catch (error) {
                    if (error.message === 'QUOTA_EXCEEDED') {
                        setSearchStatus('Daily search quota reached. Please try again tomorrow or contact administrator.', 'danger');
                        resultsEl.innerHTML = `
                            <div style="text-align:center; padding:40px; color:var(--text-secondary);">
                                <i class="fa fa-exclamation-triangle fa-3x" style="color:#ef4444; margin-bottom:15px;"></i>
                                <h3>Search Quota Exceeded</h3>
                                <p>The daily limit for automated resource research has been reached.</p>
                            </div>
                        `;
                        if (currentSearchVersion === state.searchVersion) {
                            state.isSearching = false;
                        }
                        return;
                    }
                    setSearchStatus(`Search warning: ${error.message}`, 'warning');
                }

                if (
                    state.results.length >= TARGET_INITIAL_RESULTS &&
                    relevantResultCount() >= TARGET_RELEVANT_RESULTS
                ) {
                    break;
                }
            }

            if (currentSearchVersion !== state.searchVersion) {
                return;
            }
            if (state.results.length === 0) {
                resultsEl.innerHTML = '<p class="text-center text-muted" style="padding:20px;">No results found.</p>';
                if (resultCountEl) {
                    resultCountEl.textContent = '0 resources';
                }
                setSearchStatus('No results found. Try a different focus area.', 'warning');
                if (currentSearchVersion === state.searchVersion) {
                    state.isSearching = false;
                }
                return;
            }

            await ensureAllCategoriesHaveResults(currentSearchVersion);
            if (currentSearchVersion !== state.searchVersion) {
                return;
            }

            let relevantCount = relevantResultCount();
            if (relevantCount < Math.floor(TARGET_RELEVANT_RESULTS * 0.5)) {
                const rescueQuery = `${selectedBroad.label} autism evidence based classroom intervention guide`;
                try {
                    setSearchStatus('Running precision search for higher-quality results...', 'info');
                    const rescueItems = await fetchSearchItems(rescueQuery, BROAD_FALLBACK_RESULT_LIMIT);
                    if (currentSearchVersion !== state.searchVersion) {
                        return;
                    }
                    const rescueIndices = mergeSearchItems(rescueItems);
                    if (rescueIndices.length > 0) {
                        const completed = await classifyIndices(rescueIndices, currentSearchVersion);
                        if (!completed) {
                            return;
                        }
                    }
                } catch (error) {
                    // Keep current result set when rescue query fails.
                }
                relevantCount = relevantResultCount();
            }

            if (currentSearchVersion === state.searchVersion) {
                state.isSearching = false;
                renderResults(state.results);
            }
            if (relevantCount === 0) {
                setSearchStatus(`No high-relevance resources found yet for "${selectedBroad.label}". Try another focus or refine filters.`, 'warning');
            } else {
                setSearchStatus(`Loaded ${relevantCount} high-relevance resources (${state.results.length} total checked) for "${selectedBroad.label}".`, 'success');
            }
        }

        function sourceHost(link) {
            try {
                return new URL(link).host;
            } catch (error) {
                return 'Unknown source';
            }
        }

        function renderClassificationPanel(classification, sourceContext, item = null) {
            if (!classification) {
                return '';
            }

            const primaryLabel = classification.primary_category?.label || 'Uncategorized';
            const confidenceLabel = confidencePercent(classification.confidence);
            const secondary = Array.isArray(classification.secondary_categories) ? classification.secondary_categories : [];
            const keywords = Array.isArray(classification.keywords) ? classification.keywords : [];
            const matchedTerms = Array.isArray(classification.matched_terms) ? classification.matched_terms : [];

            const secondaryHtml = secondary.length > 0
                ? `<div class="classification-row"><strong>Related categories:</strong> ${secondary.map(cat => `<span class="label label-success keyword-chip">${escapeHtml(cat.label)} (${confidencePercent(cat.confidence)})</span>`).join('')}</div>`
                : '';

            const keywordHtml = keywords.length > 0
                ? `<div class="classification-row"><strong>NLP keywords:</strong> ${keywords.map(term => `<span class="label label-default keyword-chip">${escapeHtml(term)}</span>`).join('')}</div>`
                : '';

            const matchedHtml = matchedTerms.length > 0
                ? `<div class="classification-row"><strong>Matched teaching terms:</strong> ${matchedTerms.map(term => `<span class="label label-info keyword-chip">${escapeHtml(term)}</span>`).join('')}</div>`
                : '';

            const summaryHtml = classification.summary
                ? `<p class="text-muted small" style="margin-top:8px;"><strong>NLP summary:</strong> ${escapeHtml(classification.summary)}</p>`
                : '';

            const broadHtml = classification.broad_category?.label
                ? `<span class="label label-default" style="font-size:11px;">Broad focus: ${escapeHtml(classification.broad_category.label)}</span>`
                : '';

            const quality = item?.source_quality || sourceQualityForHost(item?.link || '');
            const relevanceScore = Number(item?.relevance_score || 0);
            const relevancePercent = Math.round(relevanceScore * 100);
            const iepGoals = Array.isArray(item?.iep_goals) ? item.iep_goals : [];
            const iepHtml = iepGoals.length > 0
                ? `<div class="classification-row"><strong>IEP goal tags:</strong> ${iepGoals.map(goal => `<span class="label label-default keyword-chip">${escapeHtml(goal)}</span>`).join('')}</div>`
                : '';

            const teacherGuide = item?.teacher_guide || null;
            const teacherPlanHtml = teacherGuide
                ? `
                    <div class="teacher-plan">
                        <div><strong>Who it is for:</strong> ${escapeHtml(teacherGuide.audience || 'Classroom teachers')}</div>
                        <div><strong>Instruction goal:</strong> ${escapeHtml(teacherGuide.goal || '')}</div>
                        <div><strong>Time needed:</strong> ${escapeHtml(teacherGuide.time || '10-20 minutes')}</div>
                        <div><strong>Materials:</strong> ${escapeHtml(teacherGuide.materials || 'Teacher-selected materials')}</div>
                        <div><strong>Steps:</strong> ${escapeHtml((teacherGuide.steps || []).join(' -> '))}</div>
                        <div><strong>Use tomorrow:</strong> ${escapeHtml(teacherGuide.tomorrow || item?.teacher_action || '')}</div>
                    </div>
                `
                : '';

            return `
                <div class="classification-panel">
                    <div class="classification-top">
                        <span class="label label-primary" style="font-size:12px;">${escapeHtml(primaryLabel)}</span>
                        <span class="label quality-badge ${escapeHtml(quality.className || 'quality-medium')}">${escapeHtml(quality.label || 'Source')}</span>
                        <span class="label label-info">Relevance ${escapeHtml(relevancePercent)}%</span>
                        <small class="text-muted">Analysis source: ${escapeHtml(sourceContext)}</small> ${broadHtml}
                    </div>
                    ${secondaryHtml}
                    ${keywordHtml}
                    ${matchedHtml}
                    ${iepHtml}
                    ${summaryHtml}
                    ${teacherPlanHtml}
                </div>
            `;
        }

        function isYouTubeLink(url) {
            return url.includes('youtube.com') || url.includes('youtu.be');
        }

        function isPdf(url) {
            return /\.pdf($|[?#])/i.test(url);
        }

        function getYouTubeId(url) {
            try {
                if (url.includes('/shorts/')) return url.split('/shorts/')[1].split(/[?&]/)[0];
                if (url.includes('youtu.be/')) return url.split('youtu.be/')[1].split(/[?&]/)[0];
                const u = new URL(url);
                return u.searchParams.get('v');
            } catch {
                return null;
            }
        }

        async function openResource(index) {
            const item = state.results[index];
            if (!item) {
                return;
            }

            // Update the visit button link
            const visitBtn = document.getElementById('resourceModalVisitBtn');
            if (visitBtn) {
                visitBtn.href = item.link || '#';
            }

            resourceModalTitleEl.innerText = item.title || 'Resource Reader';
            resourceModalBodyEl.innerHTML = '<div class="loader-spinner"><i class="fa fa-refresh fa-spin fa-3x"></i><p>Loading resource...</p></div>';
            document.getElementById('resourceModal').showModal();

            // PDFs
            if (item.is_pdf || isPdf(item.link)) {
                const classification = item.classification || await classifyPayload({
                    title: item.title || '',
                    snippet: item.snippet || '',
                    text: `${item.title || ''}. ${item.snippet || ''}`,
                    broad_category: state.selectedBroadCategory,
                    mode: 'metadata'
                });
                if (classification) {
                    updateResultClassification(index, classification, 'metadata');
                }

                const pdfUrl = `api/proxy_pdf.php?url=${encodeURIComponent(item.link)}`;
                resourceModalBodyEl.innerHTML = `${renderClassificationPanel(classification, 'Metadata (title/snippet)', item)}
                    <iframe class="reader-frame" src="${pdfUrl}"></iframe>`;
                return;
            }

            // YouTube
            if (item.is_youtube || isYouTubeLink(item.link)) {
                const classification = item.classification || await classifyPayload({
                    title: item.title || '',
                    snippet: item.snippet || '',
                    text: `${item.title || ''}. ${item.snippet || ''}`,
                    broad_category: state.selectedBroadCategory,
                    mode: 'metadata'
                });
                if (classification) {
                    updateResultClassification(index, classification, 'metadata');
                }

                const vid = getYouTubeId(item.link);
                if (!vid) {
                    resourceModalBodyEl.innerHTML = `${renderClassificationPanel(classification, 'Metadata (title/snippet)', item)}
                        <div class="alert alert-warning">Unable to load video. <a href="${item.link}" target="_blank">Open Link</a></div>`;
                    return;
                }
                resourceModalBodyEl.innerHTML = `${renderClassificationPanel(classification, 'Metadata (title/snippet)', item)}
                    <iframe class="reader-frame" src="https://www.youtube-nocookie.com/embed/${vid}" frameborder="0" allowfullscreen></iframe>`;
                return;
            }

            // Extraction Logic
            try {
                const res = await fetch(`${apiBase}/extract.php`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        url: item.link
                    })
                });
                const data = await res.json();
                if (data.error) {
                    resourceModalBodyEl.innerHTML = `<div class="alert alert-danger">Extraction failed. <a href="${item.link}" target="_blank" class="btn btn-xs btn-default">Open original site</a></div>`;
                    return;
                }

                // Handle dynamic PDF detection (e.g. redirects or extensions without .pdf)
                if (data.is_pdf) {
                    const classification = item.classification || await classifyPayload({
                        title: item.title || data.title || '',
                        snippet: item.snippet || '',
                        text: `${item.title || data.title || ''}. ${item.snippet || ''}`,
                        broad_category: state.selectedBroadCategory,
                        mode: 'metadata'
                    });
                    if (classification) {
                        updateResultClassification(index, classification, 'metadata');
                    }

                    const pdfUrl = data.proxy_url || `api/proxy_pdf.php?url=${encodeURIComponent(item.link)}`;
                    resourceModalBodyEl.innerHTML = `${renderClassificationPanel(classification, 'Metadata (PDF detected during extraction)', item)}
                        <iframe class="reader-frame" src="${pdfUrl}"></iframe>`;
                    return;
                }

                const plainText = htmlToPlainText(data.content || '');
                item.extracted_text = plainText;
                const classification = await classifyPayload({
                    title: item.title || '',
                    snippet: item.snippet || '',
                    excerpt: data.excerpt || '',
                    text: `${data.title || ''}. ${data.excerpt || ''}. ${plainText}`,
                    broad_category: state.selectedBroadCategory,
                    mode: 'content'
                });
                if (classification) {
                    updateResultClassification(index, classification, 'content');
                }

                let html = renderClassificationPanel(classification, 'Full page content', item);
                if (item.is_relevant === false) {
                    html += '<div class="alert alert-warning">This page appears weakly related to the selected focus area and may be less useful for autism teaching practice.</div>';
                }
                html += `<div class="well well-sm"><strong>Byline:</strong> ${escapeHtml(data.byline || 'Unknown')} | <strong>Source:</strong> ${escapeHtml(sourceHost(item.link))}</div>`;
                html += `<div class="extracted-content">${data.content}</div>`;
                resourceModalBodyEl.innerHTML = html;
            } catch (e) {
                resourceModalBodyEl.innerHTML = `<div class="alert alert-danger">Extraction error: ${e.message}</div>`;
            }
        }

        categoryFilterEl.addEventListener('change', async (event) => {
            state.filter = event.target.value;
            const visibleCount = applyFilter();
            if (visibleCount === 0 && state.filter !== 'all' && state.filter !== 'uncategorized') {
                await ensureSelectedCategoryResults(state.searchVersion);
            }
        });

        loadBroadCategories();



    </script>

    <script src="bower_components/datatables.net/js/jquery.dataTables.min.js"></script>
    <script src="bower_components/datatables.net-bs/js/dataTables.bootstrap.min.js"></script>


    <script src="bower_components/select2/dist/js/select2.full.min.js"></script>
    <!-- Select2 -->
    <script src="bower_components/datatables.net/js/jquery.dataTables.min.js"></script>
    <script src="bower_components/datatables.net-bs/js/dataTables.bootstrap.min.js"></script>


    <script src="bower_components/bootstrap-datepicker/dist/js/bootstrap-datepicker.min.js"></script>
    <!-- bootstrap color picker -->
    <script src="bower_components/bootstrap-colorpicker/dist/js/bootstrap-colorpicker.min.js"></script>
    <!-- bootstrap time picker -->
    <script src="plugins/timepicker/bootstrap-timepicker.min.js"></script>

    <script src="bower_components/jquery-slimscroll/jquery.slimscroll.min.js"></script>
    <!-- iCheck 1.0.1 -->
    <script src="plugins/iCheck/icheck.min.js"></script>
    <!-- FastClick -->
    <script src="bower_components/fastclick/lib/fastclick.js"></script>

    <!-- Redundant scripts removed for modern UI stability -->
    <!-- Page script -->

    <script>
        $(function() {
            $('#example1').DataTable()
            $('#example2').DataTable({
                'paging': true,
                'lengthChange': false,
                'searching': false,
                'ordering': true,
                'info': true,
                'autoWidth': false
            })
        })
    </script>


    <script>
        // Select2 disabled for modern-input compatibility
        // $('.select2').select2()
        $('#datepicker').datepicker({
            autoclose: true
        });



        var r = document.getElementById("resources");
        r.className += "active";
    </script>
</body>

</html>
