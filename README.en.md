## Project Introduction

`CyberWinBackupFileScan` is a PHP5.3-compatible automatic scanner, collector and migration tool for website backup files. It is built for legacy **CyberWin Future website systems**, Windows virtual hosts and servers running low-version PHP.

This tool recursively scans all directories of your website and filters backup archives following custom wildcard rules (zip/gz/tz, files containing keyword "backup"). It adopts a tiered directory strategy to resolve long path errors caused by deeply nested folders.
Workflows include previewing file lists, exporting CSV audit logs for archiving, batch file migration and source file cleanup after manual verification. A supplementary Linux deletion script is provided to support both Windows and Linux server operation, enabling standardized unified management of website backup assets.

## 1. Core Advantages

1. **Compatibility with Legacy Environments**
Natively supports PHP 5.3, compatible with legacy Windows hosts, virtual servers and outdated website frameworks. No PHP upgrade required; works seamlessly with older CyberWin Future websites.
2. **Intelligent Tiered Directory Logic to Avoid Path Length Limits**

- Depth 1 ~ 3: Original directory structure is fully preserved for intuitive readability.
- Depth ≥ 4: Retain the first three directory levels. Path segments deeper than level 4 are encoded into filenames separated by `#`. This completely fixes inaccessible deep folders and Windows long-path limitation failures on FTP and file systems.

3. **Flexible Wildcard Matching Rules**
Supports wildcard patterns such as `*.zip`, `*backup*`, `*.gz`. Complex regular expressions are unnecessary. You can quickly locate all backup site files and freely add or remove filtering rules.
4. **Safety-First Operation Workflow (Critical Anti-Misoperation Design)**
Strict procedure: `Scan → Preview → Export Audit Log → Manual Confirmation → Execute Migration / Deletion` to prevent accidental data loss.

- Render preview file list directly on web page.
- Export complete CSV audit log recording source path, target path and directory depth for reconciliation and incident tracing.
- Supports deletion preview mode and regular expression exclusion lists to skip critical business files during cleanup.
- High-risk deletion functions are separated independently; execution is only recommended after full manual review of file lists.

5. **Decoupled Modular Design to Reduce Server I/O Load**
Scanning, copying, deletion, CSV import and export are fully independent modules. You can load historical scan results directly from CSV without repeated disk traversal, significantly lowering disk read pressure on servers.
6. **Automatic Directory Creation**
Recursively generates target backup folders during file copying; no manual creation of multi-level directories required.
7. **Cross-Platform Supporting Script**
A Linux bash deletion script is included. It reads exported CSV manifests to batch clean source files. Combined with the PHP class for Windows, it forms a dual-platform solution for mixed-server operation scenarios.

## 2. Applicable Scenarios

1. **Consolidate Dispersed Backups Across the Whole Site**
After long-term website operation, backup archives scatter across subfolders. The tool automatically scans and collects all backups into an independent date-tagged directory to eliminate messy file distribution.
2. **Server Disk Space Optimization**
After migration and manual validation, original scattered backup files can be purged in batches to free up server storage.
3. **Migration for Deeply Nested Directory Structures**
Websites with extremely deep folder trees often face inaccessible deep files via FTP or Windows file system. The path encoding strategy ensures full migration without missing any backup files.
4. **Server Migration & Website Restructuring**
When switching servers or rebuilding websites, you can filter all backup assets in one run for organized archiving, drastically cutting manual sorting time and minimizing service downtime.
5. **Standardized Operation & Audit Trail**
A CSV manifest is generated for every backup migration task, recording complete file paths to satisfy operation audit and data loss traceability requirements.
6. **Unified Backup Management for Multiple Sites**
Scan and collect backups across multiple websites on a single server to realize centralized archive management of website source code and database backup packages.

## 3. Necessity of This Tool

1. **Massive Reduction of Manual Workload**
Manual navigation, search and copy of backup files across directories is extremely time-consuming. The script performs recursive full-site scanning automatically within seconds, boosting operational efficiency dozens of times.
2. **Mitigate Human Operational Risks**
Manual sorting frequently leads to missing copies or accidental deletion of core website files. The preview-first mechanism and file exclusion capability reduce the chance of operation incidents.
3. **Bypass System-Level Path Restrictions**
Windows and legacy virtual hosts enforce a ~260-character maximum path length. The deep-path encoding mechanism guarantees complete backup migration without data loss.
4. **Establish Standardized Operation Workflows**
Unified audit records for every backup migration make backup assets searchable and traceable, solving common pain points such as scattered, forgotten or lost backup files.
5. **Reduce Business Loss Risks**
Well-organized, retrievable backup archives enable fast website recovery under threats including virus intrusions, hardware failures and accidental deletion, shortening service interruption duration.

## 4. Significance of Automated Backup Tools

1. **Data Safety Net for Websites**
Defend against hardware damage, website tampering, operational mistakes and ransomware risks to prevent permanent loss of website source code and database backups.
2. **Fast Disaster Recovery Capacity**
Centralized archived backups allow direct restoration during failures without hunting for files in cluttered folders.
3. **Standardized Operation Procedures**
Regular collection of scattered backups prevents backup archives from being buried by logs and cache files, forming a stable data protection mechanism.
4. **Simplify Server Migration Tasks**
When migrating cloud servers or relocating websites, all backup assets can be aggregated in one step to eliminate manual filtering work.
5. **Long-Term Preservation of Digital Assets**
Paired with CSV audit logs and independent archived backups, the tool supports full-lifecycle retention of website backup assets for long-term digital business operations.

## 5. Environment Requirements

- PHP ≥ 5.3 (No extra extensions; only native PHP functions required)
- Works on Windows / Linux servers
- Linux batch deletion: Bash environment

## 6. Installation Guide

1. Upload `CyberWinBackupFileScan.php` to your website root directory.
2. Confirm PHP version ≥5.3; no third-party extensions needed.
3. For Linux batch deletion, upload `linuxdel.sh` to your backup directory and grant execution permission: `chmod +x linuxdel.sh`.
4. Access the PHP file directly via browser or embed it into your website backend.

## 7. Quick Usage Guide

### 7.1 Basic PHP Class Workflow

```
<?php
// 1. Define scan root, target backup directory and filter rules
$source = __DIR__;
$today = date("Ymd");
$destFolder = $source . DIRECTORY_SEPARATOR . "Backup_Migrate_{$today}";
$matchRules = array(
    '*.zip',
    '*.gz',
    '*.tz',
    '*backup*'
);

// 2. Initialize tool class
$bs = new CyberWinBackupFileScan($source, $destFolder, $matchRules);

// 3. Scan disk only, NO modifications (preview stage)
$bs->scan();

// 4. Render preview list on webpage for verification
$bs->printList();

// 5. Export CSV audit log for reconciliation and Linux script reading
$bs->exportCsv();
```

### 7.2 Execute Migration After List Verification

```
// Batch copy all matched backup files to target directory
$bs->copyByList();

// HIGH-RISK OPERATION: Uncomment ONLY after copy verification
// $bs->deleteByList();

// Advanced deletion: Regular expression exclusion + preview mode
// $bs->deleteByListExcludepreeview(['/upload/keep/i']);
// Actual deletion with exclusion rules
// $bs->deleteByListExclude(['/upload/keep/i']);
```

### 7.3 Linux Batch Deletion Script

1. Run PHP code to generate `file_list.csv`.
2. Upload `linuxdel.sh` to the same level as your `Backup_Migrate_xxxx` folder.
3. Execute: `sh linuxdel.sh`.
4. The script previews all source files to be deleted; type `y` to confirm batch cleanup.

## 8. Project File Structure

```
CyberWinBackupFileScan/
├─ CyberWinBackupFileScan.php  # Core PHP scanner & migration class
├─ linuxdel.sh                 # Linux CSV-based batch deletion script
├─ README.md                   # Chinese documentation
└─ README.en.md                # English documentation
```

## 9. Contributing

1. Fork this repository.
2. Create feature branch `Feat_xxx`.
3. Commit your modifications.
4. Submit Pull Request for main branch merge.

## 10. Open Source License Statement

This project belongs to the Fairy Alliance open-source ecosystem. Following the philosophy of open knowledge sharing, it is free for webmasters and operation engineers.
You may modify and adapt it for various website systems. Developers are welcome to submit feature enhancements and bug fixes to build an ecosystem of lightweight website operation & backup tools.

## 11. Highlights

1. Dual-language README documents for global developers.
2. Lightweight and dependency-free; one single PHP file handles all core functions.
3. Supporting cross-platform scripts covering both Windows and Linux servers.
4. Complete preview, audit log and exclusion mechanisms balancing usability and data safety.
5. Supports legacy PHP environments and compatible with website systems built over a decade ago.

## 12. Author & Community

- Developer: Fairy Alliance / CyberWin Future Software Service
- Technical Vision: Open knowledge, co-creation and sharing, lowering the threshold of website operation and data backup for small & medium enterprises