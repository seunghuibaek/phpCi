<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Dashboard extends Manager_Controller
{
    public function index()
    {
        $this->load->library('updater');   // 뷰에서 Updater::TASKS 사용
        $this->load->model(array('stats_model', 'post_model', 'category_model', 'movie_model', 'place_model', 'log_model'));
        $range = (int) $this->input->get('days');
        if (! in_array($range, array(7, 14, 30, 90), TRUE)) $range = 30;
        $view = (string) $this->input->get('view');   // 방문 추이: day(일별) | month(월별) | year(연별)
        if (! in_array($view, array('day', 'month', 'year'), TRUE)) $view = 'day';
        $months = (int) $this->input->get('months');
        if (! in_array($months, array(12, 24, 36), TRUE)) $months = 12;
        $this->stats_model->rollup_daily();   // 어제까지 합계 채우기 (visit_daily 가 있을 때)

        $d0 = date('Y-m-d'); $d1 = date('Y-m-d', strtotime('-1 day'));
        $today = $this->stats_model->range_totals($d0, $d0);
        $yest = $this->stats_model->range_totals($d1, $d1);
        $w = $this->stats_model->range_totals(date('Y-m-d', strtotime('-6 days')), $d0);
        $wp = $this->stats_model->range_totals(date('Y-m-d', strtotime('-13 days')), date('Y-m-d', strtotime('-7 days')));
        $m = $this->stats_model->range_totals(date('Y-m-d', strtotime('-29 days')), $d0);
        $all = $this->stats_model->range_totals('2000-01-01', $d0);

        $s = $this->settings;
        $data = array(
            'range' => $range, 'view' => $view, 'months' => $months,
            'periods' => $view === 'day' ? array() : $this->stats_model->period_series($view, $months),
            'has_daily' => $this->stats_model->has_daily(), 'first_date' => $this->stats_model->first_date(),
            'retention' => max(30, (int) $s->get('visit_retention_days', '180')),
            'today' => $today, 'yest' => $yest, 'week' => $w, 'week_prev' => $wp, 'month' => $m, 'all' => $all,
            'bots' => $this->stats_model->bot_count(date('Y-m-d', strtotime('-6 days')), $d0),
            'confirm_since' => $this->stats_model->confirm_since(), 'compare' => $this->stats_model->compare(),
            'series' => $this->stats_model->daily_series($range),
            'top_paths' => $this->stats_model->top_paths($range, 10),
            'referrers' => $this->stats_model->referrers($range, 8),
            'direct' => $this->stats_model->direct_ratio($range),
            'devices' => $this->stats_model->devices($range),
            'sections' => $this->stats_model->sections($range),
            'hourly' => $this->stats_model->hourly(14),
            'post_counts' => $this->post_model->counts(),
            'cats' => $this->category_model->all_with_counts(),
            'top_posts' => $this->post_model->top_viewed(5),
            'movie' => $this->movie_model->counts(),
            'movie_rows' => $this->movie_model->latest_rows(),
            'place' => $this->place_model->counts(),
            'by_region' => $this->place_model->festival_by_region(8),
            'logs' => $this->log_model->recent(6),
            'last_ok_movies' => $s->get('last_ok_movies', ''), 'last_ok_travel' => $s->get('last_ok_travel', ''),
            'auto' => $s->get('auto_update', '1') === '1',
            'missing_keys' => array_values(array_filter(array(
                $s->api_key('KOBIS_KEY') === '' ? 'KOBIS_KEY(영화)' : '', $s->api_key('DATA_GO_KR_KEY') === '' ? 'DATA_GO_KR_KEY(축제)' : '', $s->api_key('KOPIS_KEY') === '' ? 'KOPIS_KEY(공연)' : '',
            ))),
        );
        $this->render('_manager/dashboard', $data, '대시보드');
    }
}
