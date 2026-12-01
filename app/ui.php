<?php
declare(strict_types=1);

const APP_NAME = 'Campus Hub';

/** Simple line icons, drawn as inline SVG so they work offline. */
function icon(string $name): string
{
    $paths = [
        'building' => '<path d="M3 21h18M5 21V9h4V6l3-3 3 3v3h4v12M10 21v-4h4v4M8 12h.01M8 16h.01M16 12h.01M16 16h.01M12 8h.01M12 12h.01"/>',
        'home'     => '<path d="M3 11 12 4l9 7M5 10v10h5v-6h4v6h5V10"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4M7 14h.01M12 14h.01M17 14h.01M7 17h.01M12 17h.01"/>',
        'cube'     => '<path d="M12 3 4 7.5v9L12 21l8-4.500v-9zM4 7.5l8 4.5 8-4.500M12 12v9"/>',
        'box'      => '<path d="M12 3 4 7.5v9L12 21l8-4.500v-9zM4 7.5l8 4.5 8-4.500M12 12v9M8 5.300l8 4.500v4"/>',
        'flask'    => '<path d="M9 3h6M10 3v6l-5 9a2 2 0 0 0 1.800 3h10.400a2 2 0 0 0 1.800-3l-5-9V3M7.500 15h9"/>',
        'chip'     => '<rect x="6" y="6" width="12" height="12" rx="1.500"/><rect x="10" y="10" width="4" height="4"/><path d="M9 3v3M15 3v3M9 18v3M15 18v3M3 9h3M3 15h3M18 9h3M18 15h3"/>',
        'task'     => '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V3h6v1M9 11l2 2 4-4M9 17h6"/>',
        'plus'     => '<path d="M12 5v14M5 12h14"/>',
        'add'      => '<rect x="3" y="3" width="18" height="18" rx="3"/><path d="M12 8v8M8 12h8"/>',
        'planner'  => '<path d="M8 4H5a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1h8M14 4h3a1 1 0 0 1 1 1v6M8 5V3h6v2zM7 10l1 1 2-2M12.500 10H15M7 14l1 1 2-2M12.500 14h.5"/><circle cx="17" cy="17" r="4.500"/><path d="M17 15v2.200l1.500 1"/>',
        'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'check'    => '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',
        'chevron'  => '<path d="m9 5 7 7-7 7"/>',
        'search'   => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
        'refresh'  => '<path d="M20 11a8 8 0 0 0-14.500-4M4 3v4.500h4.500M4 13a8 8 0 0 0 14.500 4M20 21v-4.500h-4.500"/>',
        'mail'     => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
    ];
    return '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true">' . $paths[$name] . '</svg>';
}

/** Page title with its icon, description and optional button. */
function heading(string $icon, string $title, string $subtitle, string $action = ''): void
{
    echo '<div class="heading"><span class="heading-icon">' . icon($icon) . '</span><div><h1>' . e($title)
        . '</h1><p>' . e($subtitle) . '</p></div>' . $action . '</div>';
}

function initials(string $name): string
{
    $words = preg_split('/\s+/', trim($name));
    $letters = mb_substr($words[0], 0, 1) . (count($words) > 1 ? mb_substr(end($words), 0, 1) : '');
    return mb_strtoupper($letters);
}

/** Which Resources tab a category belongs to. */
function resource_type(string $category): string
{
    $c = mb_strtolower($category);
    if (str_contains($c, 'tool')) return 'tools';
    foreach (['component', 'microcontroller', 'board', 'sensor', 'module'] as $word) {
        if (str_contains($c, $word)) return 'components';
    }
    return 'equipment';
}

/** Photo from public/img/items/ named after the item, or an icon if there is none. */
function resource_picture(string $name, string $category): string
{
    $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-');
    foreach (['png', 'jpg', 'jpeg', 'webp'] as $ext) {
        if ($slug !== '' && is_file(__DIR__ . "/../public/img/items/$slug.$ext")) {
            return '<img class="thumb" src="img/items/' . $slug . '.' . $ext . '" alt="">';
        }
    }
    $icons = ['tools' => 'task', 'components' => 'chip', 'equipment' => 'box'];
    return '<span class="thumb">' . icon($icons[resource_type($category)]) . '</span>';
}

/** Status and timing of an activity, shared by the Home and Activities pages. */
function activity_info(array $a): array
{
    $now = date('Y-m-d H:i:s');
    $days = (int) (new DateTime('today'))->diff(new DateTime(substr($a['due_at'], 0, 10)))->format('%r%a');
    $plural = fn (int $n) => $n . ($n === 1 ? ' day' : ' days');

    [$status, $detail] = match (true) {
        $a['completed_at'] !== null => ['Completed', 'Completed: ' . date('M j, Y', strtotime($a['completed_at']))],
        $a['due_at'] <= $now        => ['Overdue', $days < 0 ? 'Overdue by ' . $plural(-$days) : 'Overdue today'],
        $a['remind_at'] <= $now     => ['Ongoing', $days === 0 ? 'Due today' : 'Remaining: ' . $plural($days)],
        default                     => ['Upcoming', 'Reminder: ' . $plural((int) $a['remind_days']) . ' before'],
    };
    $subject = mb_strtolower($a['subject']);
    $icon = preg_match('/micro|embedded|network/', $subject) ? 'chip'
          : (preg_match('/logic|electronic|lab/', $subject) ? 'flask' : 'task');
    return ['status' => $status, 'detail' => $detail, 'icon' => $icon];
}

function activity_card(array $a): void
{
    $info = activity_info($a);
    $done = $info['status'] === 'Completed';
    ?>
    <li>
      <a class="card activity <?= strtolower($info['status']) ?>" href="activity-form?id=<?= (int) $a['id'] ?>">
        <span class="round"><?= icon($info['icon']) ?></span>
        <span class="main">
          <strong><?= e($a['title']) ?></strong>
          <span class="note"><?= e($a['notes'] !== '' ? $a['notes'] : $a['subject']) ?></span>
          <span class="badge <?= strtolower($info['status']) ?>"><?= $info['status'] ?></span>
        </span>
        <span class="when">
          <?php if (!$done): ?><span><?= icon('calendar') ?> Due: <?= date('M j, Y (D)', strtotime($a['due_at'])) ?></span><?php endif; ?>
          <span><?= icon($done ? 'check' : 'clock') ?> <?= e($info['detail']) ?></span>
        </span>
        <?= icon('chevron') ?>
      </a>
    </li>
    <?php
}
