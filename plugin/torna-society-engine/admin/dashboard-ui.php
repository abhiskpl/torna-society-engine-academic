<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function torna_admin_dashboard_placeholder() {

    if ( ! is_user_logged_in() ) {
        wp_die( 'Access denied.' );
    }

    echo '<div class="torna-app-shell">';
    echo '<h1>Dashboard</h1>';

    // ==============================
    // ADMIN / COMMITTEE VIEW
    // ==============================
    if ( torna_user_can( 'torna_view_all_data' ) ) {

        torna_render_month_snapshot_cards();
        torna_render_ownership_performance_matrix();
        torna_render_phase2_analytics();
        torna_render_complete_visualization_components();
        torna_render_fy_and_overall_summary();
        torna_render_6_month_trend_chart();
        torna_render_forecast_card();

    } else {

        // ==============================
        // OWNER VIEW
        // ==============================
        torna_render_owner_dashboard_home();

    }

    echo '</div>';

}

function torna_render_ownership_performance_matrix() {
    if ( ! torna_user_can( 'torna_view_all_data' ) ) return;
    global $wpdb;
    $rows = $wpdb->get_results("SELECT CASE WHEN f.flat_type='refugee' THEN 'refugee' WHEN o.owner_type='institutional' THEN 'builder' WHEN o.owner_type='individual' THEN 'individual' ELSE 'unclassified' END segment, COUNT(DISTINCT b.flat_id) flats, COALESCE(SUM(b.total_amount),0) demand, COALESCE(SUM(COALESCE(a.paid,0)),0) allocated, COALESCE(SUM(GREATEST(b.total_amount-COALESCE(a.paid,0),0)),0) outstanding FROM {$wpdb->prefix}torna_maintenance_bills b JOIN {$wpdb->prefix}torna_flats f ON f.flat_id=b.flat_id LEFT JOIN {$wpdb->prefix}torna_flat_ownerships ow ON ow.flat_id=b.flat_id AND ow.possession_date <= LAST_DAY(CONCAT(b.bill_month,'-01')) AND (ow.end_date IS NULL OR ow.end_date >= CONCAT(b.bill_month,'-01')) LEFT JOIN {$wpdb->prefix}torna_owners o ON o.owner_id=ow.owner_id LEFT JOIN (SELECT bill_id,SUM(allocated_amount) paid FROM {$wpdb->prefix}torna_payment_allocations WHERE is_active=1 GROUP BY bill_id) a ON a.bill_id=b.bill_id WHERE b.is_active=1 AND b.bill_status IN ('published','partially_paid','paid') GROUP BY segment ORDER BY FIELD(segment,'individual','builder','refugee','unclassified')");
    echo '<div class="torna-form-card torna-ownership-card" style="margin-top:22px;"><h3 style="margin-top:0;">Ownership Performance (bill-period)</h3><div class="torna-ownership-table-wrap"><table class="torna-ownership-table"><tr><th align="left">Segment</th><th>Flats</th><th>Demand</th><th>Allocated</th><th>Outstanding</th><th>Efficiency</th></tr>';
    foreach($rows as $r){$eff=$r->demand>0?round(($r->allocated/$r->demand)*100,1):0;echo '<tr><td>'.esc_html($r->segment).'</td><td align="right">'.intval($r->flats).'</td><td align="right">₹'.number_format($r->demand,2).'</td><td align="right">₹'.number_format($r->allocated,2).'</td><td align="right">₹'.number_format($r->outstanding,2).'</td><td align="right">'.$eff.'%</td></tr>';}
    echo '</table></div></div>';
}

function torna_render_phase2_analytics() {
    if ( ! torna_user_can( 'torna_view_all_data' ) ) return;
    global $wpdb;
    $b=$wpdb->prefix.'torna_maintenance_bills'; $p=$wpdb->prefix.'torna_payments'; $a=$wpdb->prefix.'torna_payment_allocations'; $e=$wpdb->prefix.'torna_expense_ledger';
    $months=[]; $demand=[]; $receipts=[]; $expenses=[]; for($i=11;$i>=0;$i--){$m=date('Y-m',strtotime("-$i months"));$months[]=$m;$demand[]=(float)$wpdb->get_var($wpdb->prepare("SELECT COALESCE(SUM(total_amount),0) FROM $b WHERE bill_month=%s AND is_active=1 AND bill_status IN ('published','partially_paid','paid')",$m));$receipts[]=(float)$wpdb->get_var($wpdb->prepare("SELECT COALESCE(SUM(amount),0) FROM $p WHERE DATE_FORMAT(payment_date,'%%Y-%%m')=%s AND is_active=1 AND payment_status IN ('received','cleared')",$m));$expenses[]=(float)$wpdb->get_var($wpdb->prepare("SELECT COALESCE(SUM(amount),0) FROM $e WHERE DATE_FORMAT(expense_date,'%%Y-%%m')=%s AND is_active=1",$m));}
    $age=$wpdb->get_results("SELECT CASE WHEN DATEDIFF(CURDATE(),b.due_date)<=30 THEN '0-30' WHEN DATEDIFF(CURDATE(),b.due_date)<=60 THEN '31-60' WHEN DATEDIFF(CURDATE(),b.due_date)<=90 THEN '61-90' ELSE '90+' END bucket,COUNT(*) cnt,SUM(GREATEST(b.total_amount-COALESCE(x.paid,0),0)) total FROM $b b LEFT JOIN (SELECT bill_id,SUM(allocated_amount) paid FROM $a WHERE is_active=1 GROUP BY bill_id) x ON x.bill_id=b.bill_id WHERE b.is_active=1 AND b.bill_status IN ('published','partially_paid','paid') AND GREATEST(b.total_amount-COALESCE(x.paid,0),0)>0 GROUP BY bucket ORDER BY FIELD(bucket,'0-30','31-60','61-90','90+')");
    $cats=$wpdb->get_results("SELECT c.category_name label,SUM(e.amount) total FROM $e e JOIN {$wpdb->prefix}torna_expense_categories c ON c.category_id=e.category_id WHERE e.is_active=1 GROUP BY c.category_id,c.category_name ORDER BY total DESC");
    $ind_recent=(float)$wpdb->get_var("SELECT COALESCE(SUM(p.amount),0) FROM $p p JOIN {$wpdb->prefix}torna_flats f ON f.flat_id=p.flat_id JOIN {$wpdb->prefix}torna_flat_ownerships ow ON ow.flat_id=f.flat_id AND ow.is_active=1 JOIN {$wpdb->prefix}torna_owners o ON o.owner_id=ow.owner_id AND o.owner_type='individual' WHERE p.is_active=1 AND p.payment_status IN ('received','cleared') AND p.payment_date>=DATE_SUB(CURDATE(),INTERVAL 6 MONTH)");
    $ind_forecast=round($ind_recent/6,2);
    $labels=wp_json_encode($months); $jd=wp_json_encode($demand); $jr=wp_json_encode($receipts); $je=wp_json_encode($expenses); $al=wp_json_encode(array_map(fn($r)=>$r->label,$cats)); $av=wp_json_encode(array_map(fn($r)=>(float)$r->total,$cats)); $ageL=wp_json_encode(array_map(fn($r)=>$r->bucket,$age)); $ageV=wp_json_encode(array_map(fn($r)=>(float)$r->total,$age));
    echo '<div class="torna-form-card torna-analytics-card" style="margin-top:22px;">';
    echo '<h3 style="margin-top:0;">Demand, Collections and Expenses</h3><p class="torna-page-sub">Bill month, payment date and expense date are shown separately.</p><div class="torna-analytics-chart-wrap torna-analytics-chart-wrap-trend"><canvas id="tornaPhase2Trend"></canvas></div>';
    echo '</div>';
    echo '<div class="torna-form-card torna-analytics-card" style="margin-top:18px;">';
    echo '<h3 style="margin-top:0;">Expense Category Analysis</h3><div class="torna-analytics-chart-wrap torna-analytics-chart-wrap-category"><canvas id="tornaPhase2Expense"></canvas></div>';
    echo '</div>';
    echo '<div class="torna-form-card torna-analytics-card" style="margin-top:18px;">';
    echo '<h3 style="margin-top:0;">Outstanding Ageing Analysis</h3><p class="torna-page-sub">Positive outstanding balances grouped by due-date ageing.</p><div class="torna-analytics-chart-wrap torna-analytics-chart-wrap-ageing"><canvas id="tornaPhase2Age"></canvas></div><p class="torna-page-sub">Individual-owner six-month receipt average: ₹'.number_format($ind_forecast,2).'; descriptive baseline, not AI/ML. Net movement is not a bank balance.</p>';
    echo '</div>';
    echo '<script>document.addEventListener("DOMContentLoaded",function(){const money=new Intl.NumberFormat("en-IN",{style:"currency",currency:"INR",maximumFractionDigits:2});const mk=(id,type,labels,datasets,extra={})=>{const c=document.getElementById(id);if(c)new Chart(c,{type:type,data:{labels:labels,datasets:datasets},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{position:"bottom"},tooltip:{callbacks:{label:function(ctx){return ctx.dataset.label+": "+money.format(ctx.raw||0);}}}},...extra}})};mk("tornaPhase2Trend","line",'.$labels.',[{label:"Demand (bill month)",data:'.$jd.',borderColor:"#1e3a5f"},{label:"Receipts (payment date)",data:'.$jr.',borderColor:"#147d86"},{label:"Expenses (expense date)",data:'.$je.',borderColor:"#53657a"}]);mk("tornaPhase2Expense","bar",'.$al.',[{label:"Expense amount",data:'.$av.',backgroundColor:"#53657a"}],{indexAxis:"y",scales:{x:{ticks:{callback:function(v){return money.format(v);}}}}});mk("tornaPhase2Age","bar",'.$ageL.',[{label:"Outstanding by ageing bucket",data:'.$ageV.',backgroundColor:"#8b3a46"}],{indexAxis:"y",scales:{x:{ticks:{callback:function(v){return money.format(v);}}}}});});</script>';
}

function torna_render_complete_visualization_components() {
    if ( ! torna_user_can( 'torna_view_all_data' ) ) return;
    global $wpdb;
    $b=$wpdb->prefix.'torna_maintenance_bills'; $a=$wpdb->prefix.'torna_payment_allocations';
    $range=in_array($_GET['torna_history_range']??'12',['6','12','all'],true)?($_GET['torna_history_range']??'12'):'12';
    $grain=in_array($_GET['torna_history_grain']??'monthly',['monthly','quarterly','yearly'],true)?($_GET['torna_history_grain']??'monthly'):'monthly';
    $months=[]; $demand=[]; $collect=[]; $expense=[]; $n=$range==='all'?45:(int)$range;
    for($i=$n-1;$i>=0;$i--){$m=date('Y-m',strtotime("-$i months"));$months[]=$m;$demand[]=(float)$wpdb->get_var($wpdb->prepare("SELECT COALESCE(SUM(total_amount),0) FROM $b WHERE bill_month=%s AND is_active=1 AND bill_status IN ('published','partially_paid','paid')",$m));$collect[]=(float)$wpdb->get_var($wpdb->prepare("SELECT COALESCE(SUM(amount),0) FROM {$wpdb->prefix}torna_payments WHERE DATE_FORMAT(payment_date,'%%Y-%%m')=%s AND is_active=1 AND payment_status IN ('received','cleared')",$m));$expense[]=(float)$wpdb->get_var($wpdb->prepare("SELECT COALESCE(SUM(amount),0) FROM {$wpdb->prefix}torna_expense_ledger WHERE DATE_FORMAT(expense_date,'%%Y-%%m')=%s AND is_active=1 AND reversal_of_expense_id IS NULL",$m));}
    if($grain!=='monthly'){ $g=[];$dd=[];$cc=[];$ee=[];foreach($months as $i=>$m){$y=(int)substr($m,0,4);$mo=(int)substr($m,5,2);$key=$grain==='yearly'?'FY'.($mo>=4?$y:$y-1):'Q'.(int)(floor((($mo+8)%12)/3)+1).' '.($mo>=4?$y:$y-1);$g[$key]=1;$dd[$key]=($dd[$key]??0)+$demand[$i];$cc[$key]=($cc[$key]??0)+$collect[$i];$ee[$key]=($ee[$key]??0)+$expense[$i];}$months=array_keys($g);$demand=array_values($dd);$collect=array_values($cc);$expense=array_values($ee);}
    $cats=$wpdb->get_results("SELECT c.category_name label,SUM(e.amount) total FROM {$wpdb->prefix}torna_expense_ledger e JOIN {$wpdb->prefix}torna_expense_categories c ON c.category_id=e.category_id WHERE e.is_active=1 AND e.reversal_of_expense_id IS NULL GROUP BY c.category_id,c.category_name ORDER BY total DESC");$catLabels=[];$catVals=[];$cum=[];$run=0;$catTotal=array_sum(array_map(fn($x)=>(float)$x->total,$cats));foreach($cats as $c){$catLabels[]=$c->label;$catVals[]=(float)$c->total;$run+=(float)$c->total;$cum[]=$catTotal>0?round($run/$catTotal*100,1):0;}
    $eligible=$wpdb->get_var("SELECT COUNT(DISTINCT b.flat_id) FROM $b b JOIN {$wpdb->prefix}torna_flats f ON f.flat_id=b.flat_id LEFT JOIN {$wpdb->prefix}torna_flat_ownerships ow ON ow.flat_id=b.flat_id AND ow.is_active=1 LEFT JOIN {$wpdb->prefix}torna_owners o ON o.owner_id=ow.owner_id WHERE f.flat_type!='refugee' AND o.owner_type='individual' AND b.is_active=1");
    $builder_eligible=$wpdb->get_var("SELECT COUNT(DISTINCT b.flat_id) FROM $b b JOIN {$wpdb->prefix}torna_flats f ON f.flat_id=b.flat_id LEFT JOIN {$wpdb->prefix}torna_flat_ownerships ow ON ow.flat_id=b.flat_id AND ow.is_active=1 LEFT JOIN {$wpdb->prefix}torna_owners o ON o.owner_id=ow.owner_id WHERE f.flat_type!='refugee' AND o.owner_type='institutional' AND b.is_active=1");
    $beh=$wpdb->get_results("SELECT state,COUNT(*) flats FROM (SELECT b.flat_id,CASE WHEN SUM(COALESCE(x.paid,0))=0 THEN 'Unpaid' WHEN SUM(COALESCE(x.paid,0))<SUM(b.total_amount) THEN 'Partially paid' ELSE 'Fully paid' END state FROM $b b JOIN {$wpdb->prefix}torna_flats f ON f.flat_id=b.flat_id LEFT JOIN {$wpdb->prefix}torna_flat_ownerships ow ON ow.flat_id=b.flat_id AND ow.is_active=1 LEFT JOIN {$wpdb->prefix}torna_owners o ON o.owner_id=ow.owner_id LEFT JOIN (SELECT bill_id,SUM(allocated_amount) paid FROM $a WHERE is_active=1 GROUP BY bill_id)x ON x.bill_id=b.bill_id WHERE f.flat_type!='refugee' AND o.owner_type='individual' AND b.is_active=1 GROUP BY b.flat_id) q GROUP BY state");
    $fyLabels=[];$fyDemand=[];$fyCollect=[];$fyExpense=[];$fyRows=$wpdb->get_results("SELECT CONCAT('FY',CAST(LEFT(bill_month,4) AS UNSIGNED)-IF(CAST(RIGHT(bill_month,2) AS UNSIGNED)<4,1,0)) fy,SUM(total_amount) total FROM $b WHERE is_active=1 AND bill_status IN ('published','partially_paid','paid') GROUP BY fy ORDER BY fy");foreach($fyRows as $r){$fyLabels[]=$r->fy;$fyDemand[]=(float)$r->total;$fyCollect[]=(float)$wpdb->get_var($wpdb->prepare("SELECT COALESCE(SUM(amount),0) FROM {$wpdb->prefix}torna_payments WHERE is_active=1 AND payment_status IN ('received','cleared') AND CONCAT('FY',YEAR(payment_date)-IF(MONTH(payment_date)<4,1,0))=%s",$r->fy));$fyExpense[]=(float)$wpdb->get_var($wpdb->prepare("SELECT COALESCE(SUM(amount),0) FROM {$wpdb->prefix}torna_expense_ledger WHERE is_active=1 AND reversal_of_expense_id IS NULL AND CONCAT('FY',YEAR(expense_date)-IF(MONTH(expense_date)<4,1,0))=%s",$r->fy));}
    $catBreakdown='';foreach($cats as $c){$pct=$catTotal>0?round(((float)$c->total/$catTotal)*100,1):0;$catBreakdown.='<li><span>'.esc_html($c->label).'</span><strong>₹'.number_format((float)$c->total,2).' <em>('.$pct.'%)</em></strong></li>';}
    $labels=wp_json_encode($months);$jd=wp_json_encode($demand);$jc=wp_json_encode($collect);$je=wp_json_encode($expense);$fl=wp_json_encode($fyLabels);$fd=wp_json_encode($fyDemand);$fc=wp_json_encode($fyCollect);$fe=wp_json_encode($fyExpense);$cl=wp_json_encode($catLabels);$cv=wp_json_encode($catVals);$bl=wp_json_encode(array_map(fn($x)=>$x->state,$beh));$bv=wp_json_encode(array_map(fn($x)=>(int)$x->flats,$beh));
    echo '<div id="torna-history-analysis" class="torna-form-card torna-history-card"><h3>Interactive Historical Time-Series Analysis</h3><form method="get" action="'.esc_url(admin_url('admin.php?page=torna-dashboard#torna-history-analysis')).'" class="torna-filter-form torna-history-controls"><input type="hidden" name="page" value="torna-dashboard"><select name="torna_history_range"><option value="6"'.($range==='6'?' selected':'').'>Last 6 months</option><option value="12"'.($range==='12'?' selected':'').'>Last 12 months</option><option value="all"'.($range==='all'?' selected':'').'>All available history</option></select><select name="torna_history_grain"><option value="monthly"'.($grain==='monthly'?' selected':'').'>Monthly</option><option value="quarterly"'.($grain==='quarterly'?' selected':'').'>Indian financial quarters</option><option value="yearly"'.($grain==='yearly'?' selected':'').'>Financial years</option></select><button class="torna-btn-primary" type="submit">Update analysis</button></form><p class="torna-page-sub">Demand uses bill month; collections use payment date; expenses use expense date. These are separate time dimensions.</p><div class="torna-analytics-chart-wrap torna-history-chart"><canvas id="tornaHistoricalChart"></canvas></div></div>';
    echo '<div class="torna-form-card torna-history-card"><h3>Expense Category Analysis</h3><div class="torna-expense-analysis-layout"><div class="torna-analytics-chart-wrap torna-expense-donut-chart"><canvas id="tornaExpenseCategoryChart"></canvas></div><div class="torna-expense-breakdown"><div class="torna-page-sub">Total expenditure: <strong>₹'.number_format($catTotal,2).'</strong></div><ol>'.$catBreakdown.'</ol></div></div></div>';
    echo '<div class="torna-form-card torna-history-card"><h3>Payment Behaviour (individual-owned flats)</h3><p class="torna-page-sub">Cumulative historical classification of eligible individual flats; categories are exhaustive and mutually exclusive.</p><div class="torna-analytics-chart-wrap torna-behaviour-chart"><canvas id="tornaBehaviourChart"></canvas></div><p class="torna-page-sub">Dynamic population counts: individual-owned billable flats <strong>'.intval($eligible).'</strong> · builder-owned billable flats <strong>'.intval($builder_eligible).'</strong>. Counts are read from current ownership and bill records; refugee-exempt flats are excluded.</p></div>';
    if ( ! empty($fyLabels) ) echo '<div class="torna-form-card torna-history-card"><h3>Financial-Year Comparison</h3><p class="torna-page-sub">Demand by bill month; collections by payment date; expenses by expense date.</p><div class="torna-analytics-chart-wrap torna-fy-chart"><canvas id="tornaFyChart"></canvas></div></div>';
    echo '<script>document.addEventListener("DOMContentLoaded",function(){const money=new Intl.NumberFormat("en-IN",{style:"currency",currency:"INR",maximumFractionDigits:2});const mk=(id,type,labels,datasets,opt={})=>{const c=document.getElementById(id);if(c)new Chart(c,{type:type,data:{labels:labels,datasets:datasets},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{position:"bottom"},tooltip:{callbacks:{label:x=>x.dataset.label+": "+money.format(x.raw||0)}}},...opt}})};mk("tornaHistoricalChart","line",'.$labels.',[{label:"Demand (bill month)",data:'.$jd.',borderColor:"#1e3a5f"},{label:"Collections (payment date)",data:'.$jc.',borderColor:"#147d86"},{label:"Expenses (expense date)",data:'.$je.',borderColor:"#53657a"}]);mk("tornaExpenseCategoryChart","doughnut",'.$cl.',[{label:"Expenditure",data:'.$cv.',backgroundColor:["#1e3a5f","#147d86","#b7791f","#8b3a46","#287d5a","#53657a","#64748b","#94a3b8","#334155","#0f766e"]}],{cutout:"58%",plugins:{legend:{display:window.innerWidth>600,position:"bottom",labels:{boxWidth:12,padding:10,font:{size:12}}},tooltip:{callbacks:{label:x=>x.label+": "+money.format(x.raw||0)}}}});mk("tornaBehaviourChart","doughnut",'.$bl.',[{label:"Flats",data:'.$bv.',backgroundColor:["#287d5a","#b7791f","#8b3a46"]}]);mk("tornaFyChart","bar",'.$fl.',[{label:"Demand",data:'.$fd.',backgroundColor:"#1e3a5f"},{label:"Collections",data:'.$fc.',backgroundColor:"#147d86"},{label:"Expenses",data:'.$fe.',backgroundColor:"#53657a"}]);});</script>';
}


function torna_render_owner_dashboard_home() {

    $flats = torna_my_flat_get_assigned_flats();

    echo '<div class="torna-form-card" style="margin-top:20px;">';

    echo '<h2 style="margin-top:0;">Welcome to Your Society Portal</h2>';

    if ( empty( $flats ) ) {

        echo '<div class="torna-empty-state">';
        echo '<div class="torna-empty-title">No Flat Linked</div>';
        echo '<div class="torna-empty-sub">
                Your account is not linked to any flat yet.
                Please contact the committee.
              </div>';
        echo '</div>';

        echo '</div>';
        return;
    }

    echo '<p style="color:#64748b;margin-top:6px;">
            Use this dashboard to track your bills,
            payments, notices and account status.
          </p>';

    echo '<div style="
            display:grid;
            grid-template-columns:repeat(auto-fit,minmax(200px,1fr));
            gap:16px;
            margin-top:20px;
          ">';

    /* My Flat */
    echo '<a href="' . admin_url('admin.php?page=torna-my-flat') . '" 
            class="torna-metric-card"
            style="text-decoration:none;">
            <div class="torna-metric-label">My Flat</div>
            <div class="torna-metric-value">View Details</div>
          </a>';

    /* Bills */
    echo '<a href="' . admin_url('admin.php?page=torna-my-flat&tab=bills') . '" 
            class="torna-metric-card torna-metric-highlight"
            style="text-decoration:none;">
            <div class="torna-metric-label">Bills</div>
            <div class="torna-metric-value">Check Status</div>
          </a>';

    /* Payments */
    echo '<a href="' . admin_url('admin.php?page=torna-my-flat&tab=payments') . '" 
            class="torna-metric-card torna-metric-success"
            style="text-decoration:none;">
            <div class="torna-metric-label">Payments</div>
            <div class="torna-metric-value">View History</div>
          </a>';

    /* Notices */
    echo '<a href="' . admin_url('admin.php?page=torna-my-flat&tab=notices') . '" 
            class="torna-metric-card"
            style="text-decoration:none;">
            <div class="torna-metric-label">Notices</div>
            <div class="torna-metric-value">View Updates</div>
          </a>';

    echo '</div>';

    /* How to use */
    echo '<div style="
            margin-top:24px;
            padding:16px;
            background:#fff7ed;
            border-radius:12px;
            border:1px solid #fed7aa;
          ">';

    echo '<strong>How to Use:</strong>
          <ul style="margin:10px 0 0 18px;">
              <li>Check monthly bills in Bills section</li>
              <li>Track payments and receipts</li>
              <li>See notices specific to your flat</li>
              <li>Monitor outstanding balance</li>
          </ul>';

    echo '</div>';

    echo '</div>';
}

function torna_render_month_snapshot_cards() {

    if ( ! torna_user_can( 'torna_view_all_data' ) ) {
        return;
    }

    global $wpdb;

    $bills    = $wpdb->prefix . 'torna_maintenance_bills';
    $payments = $wpdb->prefix . 'torna_payments';
    $expenses = $wpdb->prefix . 'torna_expense_ledger';

    $current_month = date('Y-m');

    /* =====================================================
       TILL DATE AGGREGATES
    ===================================================== */

    $total_demand = (float) $wpdb->get_var(
        "SELECT COALESCE(SUM(total_amount),0) FROM $bills
         WHERE bill_status IN ('published','partially_paid','paid') AND is_active = 1"
    );

    $total_collected = (float) $wpdb->get_var(
        "SELECT COALESCE(SUM(amount),0)
         FROM $payments
         WHERE payment_status IN ('received','cleared')
           AND is_active = 1"
    );

    $total_allocated = (float) $wpdb->get_var(
        "SELECT COALESCE(SUM(allocated_amount),0) FROM {$wpdb->prefix}torna_payment_allocations
         WHERE is_active = 1"
    );

    $total_expense = (float) $wpdb->get_var(
        "SELECT COALESCE(SUM(amount),0)
         FROM $expenses
         WHERE is_active = 1"
    );

    $society_outstanding = (float) $wpdb->get_var(
        "SELECT COALESCE(SUM(GREATEST(b.total_amount - COALESCE(a.paid,0),0)),0)
         FROM $bills b LEFT JOIN (
             SELECT bill_id, SUM(allocated_amount) paid
             FROM {$wpdb->prefix}torna_payment_allocations WHERE is_active=1 GROUP BY bill_id
         ) a ON a.bill_id=b.bill_id
         WHERE b.bill_status IN ('published','partially_paid','paid') AND b.is_active=1"
    );

    $flats_with_dues = (int) $wpdb->get_var(
        "SELECT COUNT(DISTINCT b.flat_id) FROM $bills b
         LEFT JOIN (SELECT bill_id,SUM(allocated_amount) paid FROM {$wpdb->prefix}torna_payment_allocations WHERE is_active=1 GROUP BY bill_id) a ON a.bill_id=b.bill_id
         WHERE b.is_active=1 AND b.bill_status IN ('published','partially_paid','paid')
           AND GREATEST(b.total_amount-COALESCE(a.paid,0),0)>0"
    );

    $fully_paid_bills = (int) $wpdb->get_var("SELECT COUNT(*) FROM $bills b LEFT JOIN (SELECT bill_id,SUM(allocated_amount) paid FROM {$wpdb->prefix}torna_payment_allocations WHERE is_active=1 GROUP BY bill_id) a ON a.bill_id=b.bill_id WHERE b.is_active=1 AND b.bill_status IN ('published','partially_paid','paid') AND COALESCE(a.paid,0)>=b.total_amount");
    $partially_paid_bills = (int) $wpdb->get_var("SELECT COUNT(*) FROM $bills b LEFT JOIN (SELECT bill_id,SUM(allocated_amount) paid FROM {$wpdb->prefix}torna_payment_allocations WHERE is_active=1 GROUP BY bill_id) a ON a.bill_id=b.bill_id WHERE b.is_active=1 AND b.bill_status IN ('published','partially_paid','paid') AND COALESCE(a.paid,0)>0 AND COALESCE(a.paid,0)<b.total_amount");
    $unpaid_bills = (int) $wpdb->get_var("SELECT COUNT(*) FROM $bills b LEFT JOIN (SELECT bill_id,SUM(allocated_amount) paid FROM {$wpdb->prefix}torna_payment_allocations WHERE is_active=1 GROUP BY bill_id) a ON a.bill_id=b.bill_id WHERE b.is_active=1 AND b.bill_status IN ('published','partially_paid','paid') AND COALESCE(a.paid,0)=0");
    $overall_efficiency = $total_demand > 0 ? round(($total_allocated/$total_demand)*100,1) : 0;
    $expense_ratio = $total_collected > 0 ? round(($total_expense/$total_collected)*100,1) : 0;
    $net_collected_expense = $total_collected - $total_expense;

    /* =====================================================
       CURRENT MONTH AGGREGATES
    ===================================================== */

    $month_demand = (float) $wpdb->get_var(
        $wpdb->prepare(
            "SELECT COALESCE(SUM(total_amount),0)
             FROM $bills
             WHERE bill_month = %s AND bill_status IN ('published','partially_paid','paid')
               AND is_active = 1",
            $current_month
        )
    );

    $month_collection = (float) $wpdb->get_var(
        $wpdb->prepare(
            "SELECT COALESCE(SUM(amount),0)
             FROM $payments
             WHERE DATE_FORMAT(payment_date,'%%Y-%%m') = %s
               AND payment_status IN ('received','cleared')
               AND is_active = 1",
            $current_month
        )
    );

    $month_expense = (float) $wpdb->get_var(
        $wpdb->prepare(
            "SELECT COALESCE(SUM(amount),0)
             FROM $expenses
             WHERE DATE_FORMAT(expense_date,'%%Y-%%m') = %s
               AND is_active = 1",
            $current_month
        )
    );

    $month_outstanding = (float) $wpdb->get_var($wpdb->prepare("SELECT COALESCE(SUM(GREATEST(b.total_amount-COALESCE(a.paid,0),0)),0) FROM $bills b LEFT JOIN (SELECT bill_id,SUM(allocated_amount) paid FROM {$wpdb->prefix}torna_payment_allocations WHERE is_active=1 GROUP BY bill_id) a ON a.bill_id=b.bill_id WHERE b.bill_month=%s AND b.is_active=1 AND b.bill_status IN ('published','partially_paid','paid')",$current_month));

    $month_efficiency = $month_demand > 0
        ? round( ($month_collection / $month_demand) * 100, 1 )
        : 0;

    /* =====================================================
       TOP SECTION – TILL DATE SNAPSHOT
    ===================================================== */

    echo '<div style="
        margin-top:20px;
        display:grid;
        grid-template-columns: repeat(auto-fit, minmax(200px,1fr));
        gap:16px;
    ">';

    echo '<div style="
        background:#fef2f2;
        border-left:4px solid #dc2626;
        padding:16px;
        border-radius:10px;
    ">
        <div style="font-size:12px;color:#991b1b;">Total Outstanding (Till Date)</div>
        <div style="font-size:24px;font-weight:700;color:#dc2626;">
            ₹' . number_format($society_outstanding,2) . '
        </div>
    </div>';

    echo '<div style="
        background:#fff7ed;
        border-left:4px solid #d97706;
        padding:16px;
        border-radius:10px;
    ">
        <div style="font-size:12px;color:#9a3412;">Flats with Dues</div>
        <div style="font-size:24px;font-weight:700;">
            ' . intval($flats_with_dues) . '
        </div>
    </div>';

    echo '<div style="
        background:#f0fdf4;
        border-left:4px solid #16a34a;
        padding:16px;
        border-radius:10px;
    ">
        <div style="font-size:12px;color:#166534;">Total Collected (All Time)</div>
        <div style="font-size:22px;font-weight:700;">
            ₹' . number_format($total_collected,2) . '
        </div>
    </div>';

    echo '<div style="
        background:#f8fafc;
        border-left:4px solid #64748b;
        padding:16px;
        border-radius:10px;
    ">
        <div style="font-size:12px;color:#475569;">Total Expenses (All Time)</div>
        <div style="font-size:22px;font-weight:700;">
            ₹' . number_format($total_expense,2) . '
        </div>
    </div>';

    echo '</div>';

    echo '<section class="torna-kpi-matrix" aria-labelledby="torna-kpi-matrix-title">';
    echo '<div class="torna-kpi-matrix-heading"><div><p class="torna-kpi-eyebrow">Financial overview</p><h2 id="torna-kpi-matrix-title">KPI Matrix</h2></div><p class="torna-kpi-context">All-time published demand and recorded transactions</p></div>';
    echo '<div class="torna-kpi-matrix-grid">';
    $kpis = [
        ['Demand', '₹'.number_format($total_demand,2), 'torna-kpi-demand'],
        ['Allocated', '₹'.number_format($total_allocated,2), 'torna-kpi-allocated'],
        ['Outstanding', '₹'.number_format($society_outstanding,2), 'torna-kpi-outstanding'],
        ['Collection efficiency', $overall_efficiency.'%', 'torna-kpi-efficiency'],
        ['Fully paid bills', number_format($fully_paid_bills), 'torna-kpi-paid'],
        ['Partially paid bills', number_format($partially_paid_bills), 'torna-kpi-partial'],
        ['Unpaid bills', number_format($unpaid_bills), 'torna-kpi-unpaid'],
        ['Collections minus expenses', '₹'.number_format($net_collected_expense,2), 'torna-kpi-net'],
    ];
    foreach ( $kpis as $kpi ) {
        echo '<div class="torna-kpi-cell '.esc_attr($kpi[2]).'"><span>'.esc_html($kpi[0]).'</span><strong>'.esc_html($kpi[1]).'</strong></div>';
    }
    echo '</div><p class="torna-kpi-footnote">Expense/collection ratio: <strong>'.esc_html($expense_ratio).'%</strong></p></section>';

    /* =====================================================
       CURRENT MONTH SNAPSHOT
    ===================================================== */

    echo '<div style="
        margin-top:22px;
        padding:16px;
        background:#ffffff;
        border-radius:14px;
        border:1px solid #e5e7eb;
    ">';

    echo '<h2 style="margin-top:0;">This Month Snapshot</h2>';

    echo '<div style="
        display:grid;
        grid-template-columns: repeat(auto-fit, minmax(150px,1fr));
        gap:12px;
    ">';

    echo '<div style="background:#f8fafc;padding:12px;border-radius:10px;">
        <div style="font-size:12px;color:#475569;">Demand</div>
        <div style="font-size:20px;font-weight:600;">
            ₹' . number_format($month_demand,2) . '
        </div>
    </div>';

    echo '<div style="background:#f0fdf4;padding:12px;border-radius:10px;">
        <div style="font-size:12px;color:#166534;">Collected</div>
        <div style="font-size:20px;font-weight:600;">
            ₹' . number_format($month_collection,2) . '
        </div>
    </div>';

    echo '<div style="background:#fff7ed;padding:12px;border-radius:10px;">
        <div style="font-size:12px;color:#9a3412;">Outstanding</div>
        <div style="font-size:20px;font-weight:600;">
            ₹' . number_format($month_outstanding,2) . '
        </div>
    </div>';

    echo '<div style="background:#f1f5f9;padding:12px;border-radius:10px;">
        <div style="font-size:12px;color:#334155;">Expenses</div>
        <div style="font-size:20px;font-weight:600;">
            ₹' . number_format($month_expense,2) . '
        </div>
    </div>';

    echo '</div>';

    /* Efficiency Bar */
    $bar_color = '#16a34a';
    if ( $month_efficiency < 70 ) $bar_color = '#d97706';
    if ( $month_efficiency < 40 ) $bar_color = '#dc2626';

    echo '<div style="margin-top:16px;">';
    echo '<div style="font-size:12px;color:#475569;margin-bottom:6px;">
        Collection Efficiency: ' . esc_html($month_efficiency) . '%
    </div>';

    echo '<div style="background:#e5e7eb;border-radius:8px;height:10px;overflow:hidden;">
            <div style="
                width:' . esc_attr($month_efficiency) . '%;
                background:' . esc_attr($bar_color) . ';
                height:10px;
            "></div>
          </div>';

    echo '</div>';

    echo '</div>';
}


function torna_render_fy_and_overall_summary() {

    if ( ! torna_user_can( 'torna_view_all_data' ) ) {
        return;
    }

    global $wpdb;

    $bills    = $wpdb->prefix . 'torna_maintenance_bills';
    $payments = $wpdb->prefix . 'torna_payments';
    $expenses = $wpdb->prefix . 'torna_expense_ledger';

    /* -----------------------------
     * FY RANGE (April–March)
     * ----------------------------- */
    $current_year  = (int) date('Y');
    $current_month = (int) date('n');

    if ( $current_month >= 4 ) {
        $fy_start = $current_year . '-04';
        $fy_end   = ($current_year + 1) . '-03';
        $fy_label = $current_year . '-' . ($current_year + 1);
    } else {
        $fy_start = ($current_year - 1) . '-04';
        $fy_end   = $current_year . '-03';
        $fy_label = ($current_year - 1) . '-' . $current_year;
    }

    /* -----------------------------
     * FY AGGREGATES
     * ----------------------------- */
    $fy_demand = (float) $wpdb->get_var(
        $wpdb->prepare(
            "SELECT COALESCE(SUM(total_amount),0)
             FROM $bills
             WHERE bill_month BETWEEN %s AND %s
               AND bill_status != 'generated'
               AND is_active = 1",
            $fy_start,
            $fy_end
        )
    );

    $fy_collection = (float) $wpdb->get_var(
        $wpdb->prepare(
            "SELECT COALESCE(SUM(amount),0)
             FROM $payments
             WHERE DATE_FORMAT(payment_date,'%%Y-%%m') BETWEEN %s AND %s
               AND payment_status IN ('received','cleared')
               AND is_active = 1",
            $fy_start,
            $fy_end
        )
    );

    $fy_expense = (float) $wpdb->get_var(
        $wpdb->prepare(
            "SELECT COALESCE(SUM(amount),0)
             FROM $expenses
             WHERE DATE_FORMAT(expense_date,'%%Y-%%m') BETWEEN %s AND %s
               AND is_active = 1",
            $fy_start,
            $fy_end
        )
    );

    $fy_efficiency = $fy_demand > 0
        ? round( ( $fy_collection / $fy_demand ) * 100, 1 )
        : 0;

    /* -----------------------------
     * OVERALL AGGREGATES
     * ----------------------------- */
    $all_demand = (float) $wpdb->get_var(
        "SELECT COALESCE(SUM(total_amount),0)
         FROM $bills
         WHERE bill_status != 'generated'
           AND is_active = 1"
    );

    $all_collection = (float) $wpdb->get_var(
        "SELECT COALESCE(SUM(amount),0)
         FROM $payments
         WHERE payment_status IN ('received','cleared')
           AND is_active = 1"
    );

    $all_expense = (float) $wpdb->get_var(
        "SELECT COALESCE(SUM(amount),0)
         FROM $expenses
         WHERE is_active = 1"
    );

    $all_efficiency = $all_demand > 0
        ? round( ( $all_collection / $all_demand ) * 100, 1 )
        : 0;

    /* =============================
     * UI
     * ============================= */
    echo '<div style="margin-top:22px;">';

    /* -------- FY SUMMARY -------- */
    echo '<div style="
        background:#ffffff;
        border-radius:14px;
        padding:16px;
        border:1px solid #e5e7eb;
        margin-bottom:16px;
    ">';

    echo '<h3 style="margin-top:0;">Financial Year ' . esc_html($fy_label) . '</h3>';

    echo '<div style="
        display:grid;
        grid-template-columns: repeat(auto-fit, minmax(150px,1fr));
        gap:12px;
    ">';

    echo '<div>
        <div style="font-size:12px;color:#475569;">Demand</div>
        <strong>₹' . number_format($fy_demand,2) . '</strong>
    </div>';

    echo '<div>
        <div style="font-size:12px;color:#475569;">Collected</div>
        <strong>₹' . number_format($fy_collection,2) . '</strong>
    </div>';

    echo '<div>
        <div style="font-size:12px;color:#475569;">Expenses</div>
        <strong>₹' . number_format($fy_expense,2) . '</strong>
    </div>';

    echo '<div>
        <div style="font-size:12px;color:#475569;">Efficiency</div>
        <strong>' . esc_html($fy_efficiency) . '%</strong>
    </div>';

    echo '</div>';
    echo '</div>';

    /* -------- OVERALL SUMMARY -------- */
    echo '<div style="
        background:#f8fafc;
        border-radius:14px;
        padding:16px;
        border:1px solid #e5e7eb;
    ">';

    echo '<h3 style="margin-top:0;">Overall (All Time)</h3>';

    echo '<div style="
        display:grid;
        grid-template-columns: repeat(auto-fit, minmax(150px,1fr));
        gap:12px;
    ">';

    echo '<div>
        <div style="font-size:12px;color:#475569;">Total Demand</div>
        <strong>₹' . number_format($all_demand,2) . '</strong>
    </div>';

    echo '<div>
        <div style="font-size:12px;color:#475569;">Total Collected</div>
        <strong>₹' . number_format($all_collection,2) . '</strong>
    </div>';

    echo '<div>
        <div style="font-size:12px;color:#475569;">Total Expenses</div>
        <strong>₹' . number_format($all_expense,2) . '</strong>
    </div>';

    echo '<div>
        <div style="font-size:12px;color:#475569;">Overall Efficiency</div>
        <strong>' . esc_html($all_efficiency) . '%</strong>
    </div>';

    echo '</div>';
    echo '</div>';

    echo '</div>';
}

function torna_get_last_6_months_trend_data() {
    global $wpdb;

    $bills    = $wpdb->prefix . 'torna_maintenance_bills';
    $payments = $wpdb->prefix . 'torna_payments';
    $expenses = $wpdb->prefix . 'torna_expense_ledger';

    $labels = [];
    $demand = [];
    $collect = [];
    $expense = [];

    for ( $i = 5; $i >= 0; $i-- ) {
        $month = date( 'Y-m', strtotime("-{$i} months") );
        $labels[] = date( 'M y', strtotime($month . '-01') );

        $m_demand = (float) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COALESCE(SUM(total_amount),0)
                 FROM $bills
                 WHERE bill_month = %s
                   AND bill_status != 'generated'
                   AND is_active = 1",
                $month
            )
        );

        $m_collect = (float) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COALESCE(SUM(amount),0)
                 FROM $payments
                 WHERE DATE_FORMAT(payment_date,'%%Y-%%m') = %s
                   AND payment_status IN ('received','cleared')
                   AND is_active = 1",
                $month
            )
        );

        $m_expense = (float) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COALESCE(SUM(amount),0)
                 FROM $expenses
                 WHERE DATE_FORMAT(expense_date,'%%Y-%%m') = %s
                   AND is_active = 1
                   AND reversal_of_expense_id IS NULL",
                $month
            )
        );

        $demand[]  = round($m_demand, 2);
        $collect[] = round($m_collect, 2);
        $expense[] = round($m_expense, 2);
    }

    return [
        'labels'  => $labels,
        'demand'  => $demand,
        'collect' => $collect,
        'expense' => $expense,
    ];
}

function torna_render_6_month_trend_chart() {

    if ( ! torna_user_can( 'torna_view_all_data' ) ) {
        return;
    }

    $data = torna_get_last_6_months_trend_data();

    echo '<div style="
        margin-top:22px;
        background:#ffffff;
        border-radius:14px;
        padding:16px;
        border:1px solid #e5e7eb;
    ">';

    echo '<h3 style="margin-top:0;">Last 6 Months Trend</h3><p style="font-size:12px;color:#64748b;margin-top:-6px;">Demand by bill month; collected by payment date; expenses by expense date.</p>';

    echo '<div style="position:relative;height:240px;">';
    echo '<canvas id="tornaTrendChart"></canvas>';
    echo '</div>';

    echo '<script>
        document.addEventListener("DOMContentLoaded", function () {
            const ctx = document.getElementById("tornaTrendChart");
            if (!ctx) return;

            new Chart(ctx, {
                type: "line",
                data: {
                    labels: ' . json_encode($data['labels']) . ',
                    datasets: [
                        {
                            label: "Demand",
                            data: ' . json_encode($data['demand']) . ',
                            borderColor: "#1e3a5f",
                            backgroundColor: "rgba(30,58,95,0.08)",
                            tension: 0.35,
                            fill: true,
                            pointRadius: 3
                        },
                        {
                            label: "Collected",
                            data: ' . json_encode($data['collect']) . ',
                            borderColor: "#147d86",
                            backgroundColor: "rgba(20,125,134,0.08)",
                            tension: 0.35,
                            fill: true,
                            pointRadius: 3
                        },
                        {
                            label: "Expenses",
                            data: ' . json_encode($data['expense']) . ',
                            borderColor: "#53657a",
                            backgroundColor: "rgba(83,101,122,0.08)",
                            tension: 0.35,
                            fill: true,
                            pointRadius: 3
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: "bottom",
                            labels: { boxWidth: 12 }
                        },
                        tooltip: {
                            callbacks: {
                                label: function(ctx) {
                                    return ctx.dataset.label + ": ₹" + ctx.raw;
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            ticks: {
                                callback: function(value) {
                                    return "₹" + value;
                                }
                            }
                        }
                    }
                }
            });
        });
    </script>';

    echo '</div>';
}

function torna_get_simple_collection_forecast() {

    global $wpdb;

    $bills    = $wpdb->prefix . 'torna_maintenance_bills';
    $payments = $wpdb->prefix . 'torna_payments';

    $total_demand = 0;
    $total_collect = 0;
    $months_count = 0;

    for ( $i = 1; $i <= 6; $i++ ) {
        $month = date( 'Y-m', strtotime("-{$i} months") );

        $demand = (float) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COALESCE(SUM(total_amount),0)
                 FROM $bills
                 WHERE bill_month = %s
                   AND bill_status != 'generated'
                   AND is_active = 1",
                $month
            )
        );

        $collect = (float) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COALESCE(SUM(amount),0)
                 FROM $payments
                 WHERE DATE_FORMAT(payment_date,'%%Y-%%m') = %s
                   AND payment_status IN ('received','cleared')
                   AND is_active = 1",
                $month
            )
        );

        if ( $demand > 0 ) {
            $total_demand  += $demand;
            $total_collect += $collect;
            $months_count++;
        }
    }

    if ( $months_count === 0 ) {
        return null;
    }

    $avg_demand     = $total_demand / $months_count;
    $efficiency_pct = $total_collect / max($total_demand,1);

    $expected_collection = $avg_demand * $efficiency_pct;
    $expected_shortfall  = max( $avg_demand - $expected_collection, 0 );

    return [
        'avg_demand'     => round($avg_demand, 2),
        'efficiency_pct' => round($efficiency_pct * 100, 1),
        'expected_collect' => round($expected_collection, 2),
        'expected_shortfall' => round($expected_shortfall, 2),
    ];
}

function torna_render_forecast_card() {

    if ( ! torna_user_can( 'torna_view_all_data' ) ) {
        return;
    }

    $forecast = torna_get_simple_collection_forecast();

    if ( ! $forecast ) {
        return;
    }

    $color = '#16a34a';
    if ( $forecast['efficiency_pct'] < 70 ) $color = '#d97706';
    if ( $forecast['efficiency_pct'] < 40 ) $color = '#dc2626';

    echo '<div style="
        margin-top:22px;
        background:#ffffff;
        border-radius:14px;
        padding:16px;
        border:1px solid #e5e7eb;
    ">';

    echo '<h3 style="margin-top:0;">Next Month Outlook</h3>';

    echo '<div style="font-size:14px;line-height:1.6;color:#1f2937;">';

    echo 'Based on the last <strong>6 months</strong>, the society typically collects
          <strong style="color:' . esc_attr($color) . ';">'
          . esc_html($forecast['efficiency_pct']) . '%</strong>
          of its maintenance demand.';

    echo '<br><br>';

    echo 'If this pattern continues, and demand remains around
          <strong>₹' . number_format($forecast['avg_demand'],2) . '</strong>,
          the expected collection next month is approximately
          <strong>₹' . number_format($forecast['expected_collect'],2) . '</strong>.';

    if ( $forecast['expected_shortfall'] > 0 ) {
        echo '<br><br>
              This may result in a potential shortfall of
              <strong style="color:#dc2626;">
              ₹' . number_format($forecast['expected_shortfall'],2) . '</strong>.';
    } else {
        echo '<br><br>
              Collections are likely to fully cover the expected demand.';
    }

    echo '</div>';

    echo '<div style="font-size:12px;color:#64748b;margin-top:10px;">
        This is a projection based on recent trends, not a guarantee.
    </div>';

    echo '</div>';
}


function torna_get_year_end_snapshot( $from, $to ) {
    global $wpdb;

    $demand = $wpdb->get_var(
        $wpdb->prepare(
            "
            SELECT SUM(total_amount)
            FROM {$wpdb->prefix}torna_maintenance_bills
            WHERE is_active = 1
              AND STR_TO_DATE(CONCAT(bill_month,'-01'), '%%Y-%%m-%%d')
                  BETWEEN %s AND %s
            ",
            $from,
            $to
        )
    );

    $collected = $wpdb->get_var(
        $wpdb->prepare(
            "
            SELECT SUM(a.allocated_amount)
            FROM {$wpdb->prefix}torna_payment_allocations a
            JOIN {$wpdb->prefix}torna_maintenance_bills b
              ON b.bill_id = a.bill_id
            WHERE a.is_active = 1
              AND b.is_active = 1
              AND STR_TO_DATE(CONCAT(b.bill_month,'-01'), '%%Y-%%m-%%d')
                  BETWEEN %s AND %s
            ",
            $from,
            $to
        )
    );

    $expenses = $wpdb->get_var(
        $wpdb->prepare(
            "
            SELECT SUM(amount)
            FROM {$wpdb->prefix}torna_expense_ledger
            WHERE is_active = 1
              AND expense_date BETWEEN %s AND %s
            ",
            $from,
            $to
        )
    );

    return [
        'demand'    => floatval( $demand ),
        'collected' => floatval( $collected ),
        'expenses'  => floatval( $expenses ),
    ];
}
