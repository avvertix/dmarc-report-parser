<?php

use Avvertix\DmarcReportParser\Data\DateRange;
use Avvertix\DmarcReportParser\Data\DmarcReport;
use Avvertix\DmarcReportParser\Data\Policy;
use Avvertix\DmarcReportParser\Data\Record;
use Avvertix\DmarcReportParser\DmarcReportParser;
use Avvertix\DmarcReportParser\Exception\InvalidRecordException;
use Avvertix\DmarcReportParser\Exception\UnsupportedFormatException;
use Avvertix\DmarcReportParser\ParserConfiguration;

it('can parse xml file', function () {
    $dmarc = new DmarcReportParser;

    $report = $dmarc->fromFile('./tests/fixtures/dmarc.xml');

    expect($report)
        ->toBeInstanceOf(DmarcReport::class);

    expect($report->version)
        ->toEqual('1.0');

    expect($report->org_name)
        ->toEqual('Enterprise Outlook');

    expect($report->email)
        ->toEqual('dmarcreport@microsoft.com');

    expect($report->report_id)
        ->toEqual('17265e8a413a4989bc4eef2c46ef08d0');

    expect($report->date_range)
        ->toBeInstanceOf(DateRange::class)
        ->begin->toEqual(new DateTimeImmutable('2024-11-25 0:00:00', new DateTimeZone('UTC')))
        ->end->toEqual(new DateTimeImmutable('2024-11-26 0:00:00', new DateTimeZone('UTC')));

    expect($report->publishedPolicy)
        ->toBeInstanceOf(Policy::class)
        ->domain->toEqual('a-domain.localhost');

    expect($report->extra_contact_info)
        ->toBeEmpty();

    expect($report->error)
        ->toBeEmpty();

    expect($report->records)
        ->toHaveCount(2)
        ->toContainOnlyInstancesOf(Record::class);
});

it('can parse xml file with missing elements', function () {
    $dmarc = new DmarcReportParser;

    $report = $dmarc->fromFile('./tests/fixtures/dmarc-missing-elements.xml');

    expect($report)
        ->toBeInstanceOf(DmarcReport::class);

    expect($report->version)
        ->toEqual('1.0');

    expect($report->org_name)
        ->toEqual('Yahoo');

    expect($report->email)
        ->toEqual('dmarchelp@yahooinc.com');

    expect($report->report_id)
        ->toEqual('1735694883.674529');

    expect($report->date_range)
        ->toBeInstanceOf(DateRange::class)
        ->begin->toEqual(new DateTimeImmutable('2024-12-31 0:00:00', new DateTimeZone('UTC')))
        ->end->toEqual(new DateTimeImmutable('2024-12-31 23:59:59', new DateTimeZone('UTC')));

    expect($report->publishedPolicy)
        ->toBeInstanceOf(Policy::class)
        ->domain->toEqual('a-domain.localhost');

    expect($report->extra_contact_info)
        ->toBeEmpty();

    expect($report->error)
        ->toBeEmpty();

    expect($report->records)
        ->toHaveCount(1)
        ->toContainOnlyInstancesOf(Record::class);
});

it('can parse xml file with empty record', function () {
    $dmarc = new DmarcReportParser(new ParserConfiguration(skipInvalidRecords: true));

    $report = $dmarc->fromFile('./tests/fixtures/dmarc-empty-record.xml');

    expect($report)
        ->toBeInstanceOf(DmarcReport::class);

    expect($report->version)
        ->toEqual('1.0');

    expect($report->org_name)
        ->toEqual('Enterprise Outlook');

    expect($report->email)
        ->toEqual('dmarcreport@microsoft.com');

    expect($report->report_id)
        ->toEqual('17265e8a413a4989bc4eef2c46ef08d0');

    expect($report->date_range)
        ->toBeInstanceOf(DateRange::class)
        ->begin->toEqual(new DateTimeImmutable('2024-11-25 0:00:00', new DateTimeZone('UTC')))
        ->end->toEqual(new DateTimeImmutable('2024-11-26 0:00:00', new DateTimeZone('UTC')));

    expect($report->publishedPolicy)
        ->toBeInstanceOf(Policy::class)
        ->domain->toEqual('a-domain.localhost');

    expect($report->extra_contact_info)
        ->toBeEmpty();

    expect($report->error)
        ->toBeEmpty();

    expect($report->records)
        ->toHaveCount(1)
        ->toContainOnlyInstancesOf(Record::class);

    expect($report->skipped_records)
        ->toBe(1);

    expect($report->records[0]->row)
        ->source_ip->toEqual('255.255.255.253')
        ->count->toEqual(1);
});

function reportWithRecord(string $record): string
{
    $xml = file_get_contents('./tests/fixtures/dmarc-missing-elements.xml');

    return preg_replace('/<record>.*<\/record>/s', $record, $xml);
}

function blankRecord(string $sourceIp = '', string $count = '0'): string
{
    return <<<XML
    <record>
        <row>
            <source_ip>{$sourceIp}</source_ip>
            <count>{$count}</count>
            <policy_evaluated><disposition></disposition><dkim></dkim><spf></spf></policy_evaluated>
        </row>
        <identifiers><header_from></header_from></identifiers>
        <auth_results><spf><domain></domain><result></result></spf></auth_results>
    </record>
    XML;
}

dataset('invalid records', [
    'self closing' => '<record/>',
    'whitespace only' => "<record>\n  </record>",
    'empty sections' => '<record><row/><identifiers/><auth_results/></record>',
    'missing sections' => '<record><row><source_ip>255.255.255.253</source_ip></row></record>',
    'blank values and zero count' => fn () => blankRecord(),
    'blank values counting messages' => fn () => blankRecord(count: '5'),
    'blank values with a source ip' => fn () => blankRecord(sourceIp: '255.255.255.253'),
    'missing count' => '<record><row><source_ip>255.255.255.253</source_ip><policy_evaluated><disposition>none</disposition><dkim>pass</dkim><spf>pass</spf></policy_evaluated></row><identifiers><header_from>a-domain.localhost</header_from></identifiers><auth_results><spf><domain>a-domain.localhost</domain><result>pass</result></spf></auth_results></record>',
    'missing spf result' => '<record><row><source_ip>255.255.255.253</source_ip><count>1</count><policy_evaluated><disposition>none</disposition><dkim>pass</dkim><spf>pass</spf></policy_evaluated></row><identifiers><header_from>a-domain.localhost</header_from></identifiers><auth_results><spf><domain>a-domain.localhost</domain></spf></auth_results></record>',
]);

it('throws on an invalid record', function (string $record) {
    (new DmarcReportParser)->fromString(reportWithRecord($record));
})->with('invalid records')->throws(InvalidRecordException::class, 'Invalid record found at position [1] in the report.');

it('skips and counts invalid records when configured', function (string $record) {
    $dmarc = new DmarcReportParser(new ParserConfiguration(skipInvalidRecords: true));

    $report = $dmarc->fromString(reportWithRecord($record));

    expect($report->records)->toBe([])
        ->and($report->skipped_records)->toBe(1);
})->with('invalid records');

it('reports position and cause of an invalid record', function () {
    $valid = '<record><row><source_ip>255.255.255.253</source_ip><count>1</count><policy_evaluated><disposition>none</disposition><dkim>pass</dkim><spf>pass</spf></policy_evaluated></row><identifiers><header_from>a-domain.localhost</header_from></identifiers><auth_results><spf><domain>a-domain.localhost</domain><result>pass</result></spf></auth_results></record>';

    try {
        (new DmarcReportParser)->fromString(reportWithRecord($valid.blankRecord()));
    } catch (InvalidRecordException $exception) {
        expect($exception->position)->toBe(2)
            ->and($exception->getPrevious())->toBeInstanceOf(ValueError::class);

        return;
    }

    $this->fail('Expected an InvalidRecordException.');
});

it('can parse zip file', function () {
    $dmarc = new DmarcReportParser;

    $report = $dmarc->fromFile('./tests/fixtures/dmarc.zip');

    expect($report)
        ->toBeInstanceOf(DmarcReport::class);

    expect($report->version)
        ->toEqual('1.0');

    expect($report->org_name)
        ->toEqual('Enterprise Outlook');

    expect($report->email)
        ->toEqual('dmarcreport@microsoft.com');

    expect($report->report_id)
        ->toEqual('17265e8a413a4989bc4eef2c46ef08d0');

    expect($report->date_range)
        ->toBeInstanceOf(DateRange::class)
        ->begin->toEqual(new DateTimeImmutable('2024-11-25 0:00:00', new DateTimeZone('UTC')))
        ->end->toEqual(new DateTimeImmutable('2024-11-26 0:00:00', new DateTimeZone('UTC')));

    expect($report->publishedPolicy)
        ->toBeInstanceOf(Policy::class)
        ->domain->toEqual('a-domain.localhost');

    expect($report->extra_contact_info)
        ->toBeEmpty();

    expect($report->error)
        ->toBeEmpty();

    expect($report->records)
        ->toHaveCount(2)
        ->toContainOnlyInstancesOf(Record::class);
});

it('can parse gzip file', function () {
    $dmarc = new DmarcReportParser;

    $report = $dmarc->fromFile('./tests/fixtures/dmarc.xml.gz');

    expect($report)
        ->toBeInstanceOf(DmarcReport::class);

    expect($report->version)
        ->toEqual('1.0');

    expect($report->org_name)
        ->toEqual('Enterprise Outlook');

    expect($report->email)
        ->toEqual('dmarcreport@microsoft.com');

    expect($report->report_id)
        ->toEqual('17265e8a413a4989bc4eef2c46ef08d0');

    expect($report->date_range)
        ->toBeInstanceOf(DateRange::class)
        ->begin->toEqual(new DateTimeImmutable('2024-11-25 0:00:00', new DateTimeZone('UTC')))
        ->end->toEqual(new DateTimeImmutable('2024-11-26 0:00:00', new DateTimeZone('UTC')));

    expect($report->publishedPolicy)
        ->toBeInstanceOf(Policy::class)
        ->domain->toEqual('a-domain.localhost');

    expect($report->extra_contact_info)
        ->toBeEmpty();

    expect($report->error)
        ->toBeEmpty();

    expect($report->records)
        ->toHaveCount(2)
        ->toContainOnlyInstancesOf(Record::class);
});

it('can parse a xml file with txt extension', function () {
    $dmarc = new DmarcReportParser;

    $report = $dmarc->fromFile('./tests/fixtures/dmarc-as-txt.txt');

    expect($report)
        ->toBeInstanceOf(DmarcReport::class);

    expect($report->version)
        ->toEqual('1.0');

    expect($report->org_name)
        ->toEqual('Enterprise Outlook');

    expect($report->email)
        ->toEqual('dmarcreport@microsoft.com');

    expect($report->report_id)
        ->toEqual('17265e8a413a4989bc4eef2c46ef08d0');

    expect($report->date_range)
        ->toBeInstanceOf(DateRange::class)
        ->begin->toEqual(new DateTimeImmutable('2024-11-25 0:00:00', new DateTimeZone('UTC')))
        ->end->toEqual(new DateTimeImmutable('2024-11-26 0:00:00', new DateTimeZone('UTC')));

    expect($report->publishedPolicy)
        ->toBeInstanceOf(Policy::class)
        ->domain->toEqual('a-domain.localhost');

    expect($report->extra_contact_info)
        ->toBeEmpty();

    expect($report->error)
        ->toBeEmpty();

    expect($report->records)
        ->toHaveCount(2)
        ->toContainOnlyInstancesOf(Record::class);
});

it('can parse xml string', function () {
    $dmarc = new DmarcReportParser;

    $xml = <<<'DMARC'
    <?xml version="1.0"?>
    <feedback xmlns:xsd="http://www.w3.org/2001/XMLSchema" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">
    <version>1.0</version>
    <report_metadata>
        <org_name>Enterprise Outlook</org_name>
        <email>dmarcreport@microsoft.com</email>
        <report_id>17265e8a413a4989bc4eef2c46ef08d0</report_id>
        <date_range>
        <begin>1732492800</begin>
        <end>1732579200</end>
        </date_range>
    </report_metadata>
    <policy_published>
        <domain>a-domain.localhost</domain>
        <adkim>s</adkim>
        <aspf>s</aspf>
        <p>reject</p>
        <sp>reject</sp>
        <pct>100</pct>
        <fo>0</fo>
    </policy_published>
    <record>
        <row>
        <source_ip>255.255.255.253</source_ip>
        <count>1</count>
        <policy_evaluated>
            <disposition>none</disposition>
            <dkim>pass</dkim>
            <spf>pass</spf>
        </policy_evaluated>
        </row>
        <identifiers>
        <envelope_to>other-domain.localhost</envelope_to>
        <envelope_from>a-domain.localhost</envelope_from>
        <header_from>a-domain.localhost</header_from>
        </identifiers>
        <auth_results>
        <dkim>
            <domain>a-domain.localhost</domain>
            <selector>dkim</selector>
            <result>pass</result>
        </dkim>
        <spf>
            <domain>a-domain.localhost</domain>
            <scope>mfrom</scope>
            <result>pass</result>
        </spf>
        </auth_results>
    </record>
    <record>
        <row>
        <source_ip>255.255.255.253</source_ip>
        <count>1</count>
        <policy_evaluated>
            <disposition>none</disposition>
            <dkim>pass</dkim>
            <spf>fail</spf>
        </policy_evaluated>
        </row>
        <identifiers>
        <envelope_to>other-domain.localhost</envelope_to>
        <envelope_from>a-domain.localhost</envelope_from>
        <header_from>a-domain.localhost</header_from>
        </identifiers>
        <auth_results>
        <dkim>
            <domain>a-domain.localhost</domain>
            <selector>dkim</selector>
            <result>pass</result>
        </dkim>
        <spf>
            <domain>a-domain.localhost</domain>
            <scope>mfrom</scope>
            <result>temperror</result>
        </spf>
        </auth_results>
    </record>
    </feedback>
    DMARC;

    $report = $dmarc->fromString($xml);

    expect($report)
        ->toBeInstanceOf(DmarcReport::class);

    expect($report->version)
        ->toEqual('1.0');

    expect($report->org_name)
        ->toEqual('Enterprise Outlook');

    expect($report->email)
        ->toEqual('dmarcreport@microsoft.com');

    expect($report->report_id)
        ->toEqual('17265e8a413a4989bc4eef2c46ef08d0');

    expect($report->date_range)
        ->toBeInstanceOf(DateRange::class)
        ->begin->toEqual(new DateTimeImmutable('2024-11-25 0:00:00', new DateTimeZone('UTC')))
        ->end->toEqual(new DateTimeImmutable('2024-11-26 0:00:00', new DateTimeZone('UTC')));

    expect($report->publishedPolicy)
        ->toBeInstanceOf(Policy::class)
        ->domain->toEqual('a-domain.localhost');

    expect($report->extra_contact_info)
        ->toBeEmpty();

    expect($report->error)
        ->toBeEmpty();

    expect($report->records)
        ->toHaveCount(2)
        ->toContainOnlyInstancesOf(Record::class);
});

it('reports the version as found', function (string $element, string $expected) {
    $xml = str_replace('<version>1.0</version>', $element, file_get_contents('./tests/fixtures/dmarc.xml'), $replaced);

    expect($replaced)->toBe(1);

    $report = (new DmarcReportParser)->fromString($xml);

    expect($report->version)->toBe($expected)
        ->and($report->records)->toHaveCount(2);
})->with([
    'expected' => ['<version>1.0</version>', '1.0'],
    'without decimals' => ['<version>1</version>', '1'],
    'lower' => ['<version>0.1</version>', '0.1'],
    'higher' => ['<version>2.0</version>', '2.0'],
    'surrounded by spaces' => ["<version>\n 1.0 </version>", '1.0'],
    'missing' => ['', '1.0'],
]);

it('refuses a version that is not a decimal', function (string $element, string $found) {
    $xml = str_replace('<version>1.0</version>', $element, file_get_contents('./tests/fixtures/dmarc.xml'), $replaced);

    expect($replaced)->toBe(1);

    expect(fn () => (new DmarcReportParser)->fromString($xml))
        ->toThrow(InvalidArgumentException::class, "Invalid version identifier found. Expected a decimal number, found [{$found}]");
})->with([
    'text' => ['<version>draft</version>', 'draft'],
    'semantic version' => ['<version>1.0.0</version>', '1.0.0'],
    'exponent' => ['<version>1e0</version>', '1e0'],
    'blank' => ['<version> </version>', ''],
    'self closing' => ['<version/>', ''],
]);

it('refuse to parse a txt file', function () {
    $dmarc = new DmarcReportParser;

    $dmarc->fromFile('./tests/fixtures/plain.txt');
})->throws(UnsupportedFormatException::class, 'Unsupported format [text/plain] for file [plain.txt]. Expecting xml, zip, gzip.');
