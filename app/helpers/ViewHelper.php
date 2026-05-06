<?php
function escape($text) {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function formatTime($timeStr) {
    if (!$timeStr) return '';
    $parts = explode(':', $timeStr);
    $hour = (int)$parts[0];
    $minute = $parts[1];
    $ampm = $hour >= 12 ? 'PM' : 'AM';
    $displayHour = $hour % 12;
    $displayHour = $displayHour == 0 ? 12 : $displayHour;
    return "$displayHour:$minute $ampm";
}

function formatDate($dateStr) {
    if (!$dateStr) return '';
    $date = new DateTime($dateStr);
    return $date->format('M d, Y');
}

function darkenColor($hex) {
    $hex = ltrim($hex, '#');
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));
    
    $r = floor($r * 0.8);
    $g = floor($g * 0.8);
    $b = floor($b * 0.8);
    
    return sprintf("#%02x%02x%02x", $r, $g, $b);
}

function renderTimetableGrid($timetable) {
    $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
    $html = '<div class="timetable-grid" style="display: grid; grid-template-columns: 80px repeat(7, 1fr); min-height: 1440px;">';
    
    // Time labels
    for ($hour = 0; $hour < 24; $hour++) {
        $html .= '<div class="time-label" style="grid-column: 1; grid-row: ' . ($hour * 60 + 1) . ' / span 60; padding: 20px 8px; border-bottom: 1px solid rgba(255,255,255,0.1);">';
        $html .= formatTime(sprintf("%02d:00", $hour));
        $html .= '</div>';
    }
    
    // Day headers and blocks
    foreach ($days as $index => $day) {
        $colIndex = $index + 2;
        
        // Header
        $html .= '<div style="grid-column: ' . $colIndex . '; grid-row: 1 / span 30; text-align: center; padding: 12px; background: rgba(102,126,234,0.2); position: sticky; top: 0;">';
        $html .= $day;
        $html .= '</div>';
        
        // Class blocks
        if (isset($timetable[$day])) {
            foreach ($timetable[$day] as $class) {
                $parts = explode(':', $class['start_time']);
                $startMinutes = (int)$parts[0] * 60 + (int)$parts[1];
                $endParts = explode(':', $class['end_time']);
                $endMinutes = (int)$endParts[0] * 60 + (int)$endParts[1];
                $duration = $endMinutes - $startMinutes;
                
                $color = $class['color'] ?? '#667eea';
                $darkColor = darkenColor($color);
                
                $html .= '<div class="subject-block" style="grid-column: ' . $colIndex . '; grid-row: ' . ($startMinutes + 31) . ' / span ' . $duration . '; margin: 2px; border-radius: 8px; padding: 8px; cursor: pointer; background: linear-gradient(135deg, ' . $color . ', ' . $darkColor . ');" onclick="editClass(\'' . addslashes($day) . '\', \'' . addslashes($class['subject']) . '\', \'' . $class['start_time'] . '\', \'' . $class['end_time'] . '\', \'' . $color . '\')">';
                $html .= '<div style="font-weight: bold; font-size: 0.8rem;">' . escape($class['subject']) . '</div>';
                $html .= '<div style="font-size: 0.65rem; opacity: 0.8;">' . formatTime($class['start_time']) . '-' . formatTime($class['end_time']) . '</div>';
                $html .= '</div>';
            }
        }
    }
    
    $html .= '</div>';
    return $html;
}
?>