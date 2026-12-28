<?php

namespace Espo\Modules\SmartSuite\Classes\Service;

use Espo\Core\Exceptions\BadRequest;
use Espo\Core\Exceptions\NotFound;
use Espo\ORM\EntityManager;

class ReportService
{
    private const QUERIES = [
        'Opportunities by Stage' => [
            'sql' => "SELECT COALESCE(stage, '(none)') AS label, COUNT(*) AS value, COALESCE(SUM(amount), 0) AS extra FROM opportunity WHERE deleted = 0 GROUP BY stage ORDER BY value DESC",
            'extraLabel' => 'Amount',
        ],
        'Leads by Status' => [
            'sql' => "SELECT COALESCE(status, '(none)') AS label, COUNT(*) AS value FROM lead WHERE deleted = 0 GROUP BY status ORDER BY value DESC",
        ],
        'Properties by Status' => [
            'sql' => "SELECT COALESCE(status, '(none)') AS label, COUNT(*) AS value FROM real_estate_property WHERE deleted = 0 GROUP BY status ORDER BY value DESC",
        ],
        'Quotes by Status' => [
            'sql' => "SELECT COALESCE(status, '(none)') AS label, COUNT(*) AS value, COALESCE(SUM(total), 0) AS extra FROM sr_quote WHERE deleted = 0 GROUP BY status ORDER BY value DESC",
            'extraLabel' => 'Total',
        ],
        'Invoices by Status' => [
            'sql' => "SELECT COALESCE(status, '(none)') AS label, COUNT(*) AS value, COALESCE(SUM(total), 0) AS extra FROM sr_invoice WHERE deleted = 0 GROUP BY status ORDER BY value DESC",
            'extraLabel' => 'Total',
        ],
        'Sales Orders by Month' => [
            'sql' => "SELECT DATE_FORMAT(created_at, '%Y-%m') AS label, COUNT(*) AS value, COALESCE(SUM(total), 0) AS extra FROM sr_sales_order WHERE deleted = 0 GROUP BY DATE_FORMAT(created_at, '%Y-%m') ORDER BY label",
            'extraLabel' => 'Total',
        ],
        'Purchase Orders by Status' => [
            'sql' => "SELECT COALESCE(status, '(none)') AS label, COUNT(*) AS value, COALESCE(SUM(total), 0) AS extra FROM sr_purchase_order WHERE deleted = 0 GROUP BY status ORDER BY value DESC",
            'extraLabel' => 'Total',
        ],
        'Tasks by Status' => [
            'sql' => "SELECT COALESCE(status, '(none)') AS label, COUNT(*) AS value FROM task WHERE deleted = 0 GROUP BY status ORDER BY value DESC",
        ],
        'Projects by Status' => [
            'sql' => "SELECT COALESCE(status, '(none)') AS label, COUNT(*) AS value FROM sr_project WHERE deleted = 0 GROUP BY status ORDER BY value DESC",
        ],
        'Stock Levels' => [
            'sql' => "SELECT CONCAT(name, IF(sku IS NULL OR sku = '', '', CONCAT(' (', sku, ')'))) AS label, stock_quantity AS value, reorder_level AS extra FROM sr_product WHERE deleted = 0 ORDER BY stock_quantity ASC",
            'extraLabel' => 'Reorder Level',
        ],
        'Bookings by Status' => [
            'sql' => "SELECT COALESCE(status, '(none)') AS label, COUNT(*) AS value FROM sr_booking WHERE deleted = 0 GROUP BY status ORDER BY value DESC",
        ],
        'Top Accounts by Opportunity Amount' => [
            'sql' => "SELECT a.name AS label, COUNT(DISTINCT o.id) AS value, COALESCE(SUM(o.amount), 0) AS extra FROM account a JOIN opportunity o ON o.account_id = a.id AND o.deleted = 0 WHERE a.deleted = 0 GROUP BY a.id, a.name ORDER BY extra DESC LIMIT 10",
            'extraLabel' => 'Amount',
        ],
    ];

    public function __construct(private EntityManager $entityManager) {}

    /**
     * @return array<string, mixed>
     */
    public function run(string $reportId): array
    {
        $report = $this->entityManager->getEntityById('SrReport', $reportId);

        if (!$report) {
            throw new NotFound("Report not found.");
        }

        $type = (string) $report->get('reportType');

        if (!isset(self::QUERIES[$type])) {
            throw new BadRequest("Unsupported report type.");
        }

        $def = self::QUERIES[$type];
        $pdo = $this->entityManager->getPDO();
        $statement = $pdo->query($def['sql']);

        if ($statement === false) {
            throw new BadRequest("Report query failed.");
        }

        $rawRows = $statement->fetchAll(\PDO::FETCH_ASSOC);
        $rows = [];

        foreach ($rawRows as $rawRow) {
            $row = [
                'label' => (string) ($rawRow['label'] ?? ''),
                'value' => (float) ($rawRow['value'] ?? 0),
            ];

            if (array_key_exists('extra', $rawRow)) {
                $row['extra'] = (float) ($rawRow['extra'] ?? 0);
            }

            $rows[] = $row;
        }

        $columns = [
            ['key' => 'label', 'label' => 'Label'],
            ['key' => 'value', 'label' => 'Count'],
        ];

        if (isset($def['extraLabel'])) {
            $columns[] = ['key' => 'extra', 'label' => $def['extraLabel']];
        }

        $report->set('lastRunAt', date('Y-m-d H:i:s'));
        $this->entityManager->saveEntity($report, ['skipWorkflow' => true]);

        return [
            'reportId' => $report->getId(),
            'title' => (string) $report->get('name'),
            'type' => $type,
            'chartType' => (string) ($report->get('chartType') ?: 'Bar'),
            'columns' => $columns,
            'rows' => $rows,
        ];
    }
}
