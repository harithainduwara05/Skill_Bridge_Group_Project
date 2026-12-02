 <div class="full-width-section">
    <div class="card">
        <div class="card-header">
            <h3>Top Performing Universities</h3>
            <a href="university.php" class="btn-outline">View All Universities</a>
        </div>
        <div class="card-body" style="padding:0; overflow-x: auto;">
            <table class="data-table">
                <?php 
                    $TableColumns = ["University Name", "Students", "Active Projects", "Completion Rate", "Status"];
                    include dirname(__DIR__) . "/Common/TableHeder.php";
                ?>
                <tbody>
                    <?php if (empty($popularUni)): ?>
                        <tr>
                            <td colspan="5" style="text-align:center; padding: 20px; color: #6b7280;">
                                No university performance data available.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php
                        $limit = min(count($popularUni), 3);
                        for ($x = 0; $x < $limit; $x++):
                            $uniRow = $popularUni[$x];
                            $uniName = $uniRow['UNIVERSITY NAME'] ?? 'Unknown';
                            $studentsCount = (int)($uniRow['STUDENTS'] ?? 0);
                            $activeProjects = (int)($uniRow['ACTIVE PROJECTS'] ?? 0);
                            $completedProjects = (int)($uniRow['COMPLETED PROJECTS'] ?? 0);
                            $totalProjects = (int)($uniRow['TOTAL PROJECTS'] ?? 0);

                            $completionRate = ($totalProjects > 0)
                                ? (int)round(($completedProjects / $totalProjects) * 100)
                                : 0;

                            $progressClass = ($completionRate >= 70) ? 'high' : (($completionRate >= 40) ? 'medium' : 'low');

                            $rawStatus = $uniRow['status'] ?? 'Inactive';
                            $statusKey = strtolower(trim($rawStatus));
                            if ($statusKey === 'active') {
                                $statusClass = 'active';
                            } elseif ($statusKey === 'hold' || $statusKey === 'pending') {
                                $statusClass = 'hold';
                            } else {
                                $statusClass = 'inactive';
                            }
                        ?>
                        <tr>
                            <td>
                                <div class="university-info">
                                    <div class="university-logo mit">
                                        <?php echo htmlspecialchars(strtoupper(substr($uniName, 0, 1)), ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                    <span class="university-name"><?php echo htmlspecialchars($uniName, ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                            </td>
                            <td><?php echo $studentsCount; ?></td>
                            <td><?php echo $activeProjects; ?></td>
                            <td>
                                <div class="progress-bar-container">
                                    <div class="progress-bar">
                                        <div class="progress-bar-fill <?php echo $progressClass; ?>" style="width:<?php echo $completionRate; ?>%;">
                                        </div>
                                    </div>
                                    <span class="progress-text"><?php echo $completionRate; ?>%</span>
                                </div>
                            </td>
                            <td><span class="badge-status <?php echo $statusClass; ?>"><?php echo htmlspecialchars($rawStatus, ENT_QUOTES, 'UTF-8'); ?></span></td>
                        </tr>
                        <?php endfor; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>