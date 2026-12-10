"""Convert docs/NCR-CURRENT-CODE-FLOW-2026-09-21.md into an editable diagrams.net document.
No third-party packages; all shapes and connectors are native draw.io mxCells.
"""
from pathlib import Path
import re
import html
import xml.etree.ElementTree as ET

DOCS = Path(__file__).resolve().parent
SRC = DOCS / 'NCR-CURRENT-CODE-FLOW-2026-09-21.md'
OUT = DOCS / 'NCR-CURRENT-CODE-FLOW-2026-09-21.drawio'
source = SRC.read_text(encoding='utf-8')
mermaid = source.split('```mermaid\n', 1)[1].split('\n```', 1)[0]
node_pat = r'(?:\(\[.*?\]\)|\[".*?"\]|\{.*?\}|\[.*?\])'
line_pat = re.compile(r'^\s*(?P<src>[A-Z][A-Z_0-9]*)(?P<srcdef>'+node_pat+r')?\s*(?P<arrow>-->|-\.->)\s*(?:\|(?P<label>[^|]+)\|)?\s*(?P<dst>[A-Z][A-Z_0-9]*)(?P<dstdef>'+node_pat+r')?\s*$')
nodes = {}
edges = []
for raw in mermaid.splitlines():
    line = raw.strip()
    if not line or line.startswith('flowchart'):
        continue
    m = line_pat.fullmatch(line)
    if not m:
        raise ValueError(f'Unparsed Mermaid line: {line}')
    for key, shape in [('src', 'srcdef'), ('dst', 'dstdef')]:
        ident, definition = m[key], m[shape]
        if definition:
            if definition.startswith('(['):
                label, kind = definition[2:-2], 'terminal'
            elif definition.startswith('['):
                label, kind = definition[2:-2] if definition.startswith('["') else definition[1:-1], 'process'
            elif definition.startswith('{'):
                label, kind = definition[1:-1], 'decision'
            else:
                raise ValueError(definition)
            previous = nodes.get(ident)
            if previous is not None and previous != (label, kind):
                raise ValueError(f'Conflicting definitions for {ident}')
            nodes[ident] = (label, kind)
    edges.append((m['src'], m['dst'], m['label'] or '', m['arrow'] == '-.->'))

# Stable, deliberately spacious coordinates: left = correction/rework,
# center = primary NCR path, right = destruction/optional closure.
columns = {'L': 100, 'C': 740, 'R': 1380}
positions = {
    'START': ('C', 0), 'CREATE': ('C', 1), 'SUBMIT': ('C', 2),
    'REVIEW_GATE': ('C', 3), 'RETURNED': ('L', 4), 'REVIEW': ('C', 4),
    'EDIT': ('L', 5), 'REVIEW_RESULT': ('C', 5),
    'DISP_DRAFT': ('C', 6), 'DISP_SUBMIT': ('C', 7),
    'MANAGER': ('C', 8), 'DISP_RETURN': ('L', 9),
    'DISP_REVISE': ('L', 10), 'DISP_OK': ('C', 9),
    'PLAN': ('C', 10), 'PLAN_SUBMIT': ('C', 11),
    'ACTION_DECISION': ('C', 12), 'ACTION_REJECT': ('L', 13),
    'SCRAP': ('C', 13), 'DEST_PENDING': ('R', 14),
    'DEST_DECISION': ('R', 15), 'DEST_REJECT': ('R', 16),
    'EXECUTE': ('C', 16), 'EXEC_UPDATE': ('C', 17),
    'VERIFY_SUBMIT': ('C', 18), 'VERIFY_DECISION': ('C', 19),
    'REWORK_RETURN': ('L', 20), 'QA_STAGE': ('C', 20),
    'REWORK_START': ('L', 21), 'QA_RETURN': ('C', 21),
    'QA_RESULT': ('C', 22), 'QA_READY': ('C', 23),
    'QA_PENDING': ('C', 24), 'CLOSURE_MGR': ('R', 25),
    'CLOSED': ('C', 25),
}
if set(nodes) != set(positions):
    raise ValueError(f'Unmapped={set(nodes)-set(positions)}, Undefined={set(positions)-set(nodes)}')
for a, b, _, _ in edges:
    if a not in nodes or b not in nodes:
        raise ValueError(f'Undefined edge {a} -> {b}')

mxfile = ET.Element('mxfile', {'host': 'app.diagrams.net', 'modified': '2026-09-21T00:00:00.000Z', 'agent': 'NCR source conversion', 'version': '24.7.17', 'type': 'device'})

def new_page(page_id, name, page_width, page_height):
    diagram = ET.SubElement(mxfile, 'diagram', {'id': page_id, 'name': name})
    model = ET.SubElement(diagram, 'mxGraphModel', {'dx': '1400', 'dy': '850', 'grid': '1', 'gridSize': '10', 'guides': '1', 'tooltips': '1', 'connect': '1', 'arrows': '1', 'fold': '1', 'page': '1', 'pageScale': '1', 'pageWidth': str(page_width), 'pageHeight': str(page_height), 'math': '0', 'shadow': '0'})
    root = ET.SubElement(model, 'root')
    ET.SubElement(root, 'mxCell', {'id': '0'})
    ET.SubElement(root, 'mxCell', {'id': '1', 'parent': '0'})
    return root

def cell(root, ident, label, x, y, w=380, h=96, kind='process', tint='blue'):
    fills = {'blue': ('#EAF3FF', '#4775C7'), 'green': ('#EAF8EE', '#44966B'),
             'amber': ('#FFF4DF', '#D39432'), 'red': ('#FCECED', '#CA5F66'),
             'purple': ('#F1ECFF', '#8B6BC0'), 'neutral': ('#F5F6F8', '#7B8794')}
    fill, stroke = fills[tint]
    shape = {'terminal': 'ellipse;', 'decision': 'rhombus;', 'process': 'rounded=1;arcSize=12;'}[kind]
    style = ('whiteSpace=wrap;html=1;'+shape+'strokeColor='+stroke+';fillColor='+fill+
             ';fontColor=#18283B;fontSize=14;fontFamily=Arial;align=center;verticalAlign=middle;spacing=9;strokeWidth=2;')
    label = html.unescape(label).replace('<br/>', '<br>').replace('\n', '<br>')
    node = ET.SubElement(root, 'mxCell', {'id': ident, 'value': label, 'style': style, 'vertex': '1', 'parent': '1'})
    ET.SubElement(node, 'mxGeometry', {'x': str(x), 'y': str(y), 'width': str(w), 'height': str(h), 'as': 'geometry'})
    return node

def edge(root, ident, a, b, label='', dashed=False, color='#70839A'):
    style = ('edgeStyle=orthogonalEdgeStyle;rounded=1;orthogonalLoop=1;jettySize=auto;html=1;'
             'endArrow=block;endFill=1;strokeWidth=2;strokeColor='+color+';'
             + ('dashed=1;dashPattern=7 5;' if dashed else '')
             + 'fontSize=12;fontColor=#34445A;labelBackgroundColor=#FFFFFF;')
    e = ET.SubElement(root, 'mxCell', {'id': ident, 'value': label, 'style': style, 'edge': '1', 'parent': '1', 'source': a, 'target': b})
    ET.SubElement(e, 'mxGeometry', {'relative': '1', 'as': 'geometry'})

root = new_page('ncr-workflow', '01 NCR Workflow - Editable', 1970, 4140)
cell(root, 'TITLE', 'NCR • CURRENT WORKFLOW | extracted from source code • 21 Sep 2026', 100, 24, 1670, 56, 'process', 'neutral')
for ident, (label, kind) in nodes.items():
    col, level = positions[ident]
    tint = ('green' if ident in ('START','CLOSED','DISP_OK','QA_STAGE') else
            'red' if ident in ('RETURNED','DISP_RETURN','ACTION_REJECT','DEST_REJECT','REWORK_RETURN') else
            'amber' if kind == 'decision' or ident in ('DEST_PENDING','QA_PENDING') else
            'purple' if col == 'R' else 'blue')
    h = 112 if kind == 'decision' else 104
    cell(root, ident, label, columns[col], 120 + level * 150, 380, h, kind, tint)
for i, (a, b, label, dashed) in enumerate(edges, 1):
    edge(root, f'flow-e{i:03d}', a, b, label, dashed, '#9272B8' if dashed else '#647B98')
cell(root, 'NOTE', 'หมายเหตุ: เส้นประ closureDecision เป็นทางเลือก ไม่ใช่ prerequisite ของ close(); CANCELLED พบใน config/seed แต่ไม่พบ route เปลี่ยนสถานะในขอบเขตที่ตรวจ', 100, 4070, 1670, 55, 'process', 'amber')

arch = new_page('ncr-architecture', '02 Architecture and Findings', 1900, 1560)
cell(arch, 'ARCH_TITLE', 'NCR • REQUEST / SERVICE / DATABASE / NOTIFICATION', 90, 30, 1660, 60, 'process', 'neutral')
for ident, label, x, y, w, tint in [
    ('USER', 'ผู้ใช้ / Role + Permission', 90, 140, 330, 'blue'),
    ('ROUTE', 'routes/web.php<br>auth + NCR HTTP endpoints', 495, 140, 370, 'blue'),
    ('CTRL', 'NcrReportController<br>validate + permission', 940, 140, 370, 'blue'),
    ('SVC', 'NcrWorkflowService<br>business transitions', 1385, 140, 370, 'green'),
    ('VIS', 'NcrVisibilityService<br>scope / canView', 940, 325, 370, 'purple'),
    ('REPORT', 'ncr_reports<br>current_status, version_no', 1385, 325, 370, 'green'),
    ('HISTORY', 'ncr_status_history<br>audit / history', 1385, 485, 370, 'neutral'),
    ('REVIEW_DB', 'reviews + dispositions<br>approvals', 90, 485, 370, 'neutral'),
    ('ACTION_DB', 'actions + cycles<br>plan snapshots', 495, 485, 370, 'neutral'),
    ('VERIFY_DB', 'verifications + QA followups<br>closures', 940, 485, 370, 'neutral'),
    ('EVENT', 'NcrWorkflowActivity<br>เฉพาะบาง action', 1385, 665, 370, 'amber'),
    ('LISTENER', 'CreateNcrNotification<br>EventServiceProvider', 940, 665, 370, 'amber'),
    ('NOTIFICATION', 'notifications<br>IN_APP', 495, 665, 370, 'amber'),
    ('FILE', 'NcrFileUploadService<br>attachments', 90, 665, 370, 'purple'),
]:
    cell(arch, ident, label, x, y, w, 95, 'process', tint)
for i,(a,b,label) in enumerate([
    ('USER','ROUTE','HTTP'), ('ROUTE','CTRL','dispatch'), ('CTRL','SVC','call'),
    ('CTRL','VIS','read visibility'), ('SVC','REPORT','write'), ('SVC','HISTORY','transition'),
    ('SVC','REVIEW_DB','read / write'), ('SVC','ACTION_DB','read / write'),
    ('SVC','VERIFY_DB','read / write'), ('SVC','EVENT','dispatch'),
    ('EVENT','LISTENER','mapped listener'), ('LISTENER','NOTIFICATION','insert'),
    ('SVC','FILE','store')], 1):
    edge(arch, f'arch-e{i:02d}', a, b, label)
cell(arch, 'FINDINGS_TITLE', 'CODE FINDINGS / UNCERTAINTIES', 90, 845, 1660, 52, 'process', 'neutral')
findings = [
    '01  Disposition label อ้าง Deputy MD แต่ ncr.disposition.approve ใน Seeder ผูก Plant Manager; workflow เก็บ PLANT_MANAGER_APPROVAL',
    '02  closureDecision มี endpoint แต่ close() ไม่บังคับ manager approval; APPROVED คง status PENDING_QA_CLOSURE',
    '03  CANCELLED อยู่ใน config/seed แต่ไม่พบ cancel route / service ในโมดูลที่ตรวจ',
    '04  submitActionsForVerification ตั้ง required actions เป็น COMPLETED / 100% ใน service เอง',
    '05  Initial Review COMPLETE สร้าง disposition DRAFT โดยสถานะ NCR ยังคง INITIAL_REVIEW',
    '06  Static source inspection เท่านั้น ยังไม่ได้ทดสอบ runtime หรือยืนยัน migrations / production permissions',
]
for i, finding in enumerate(findings):
    cell(arch, f'FINDING_{i+1}', finding, 90, 920+i*96, 1660, 78, 'process', 'amber' if i < 3 else 'neutral')

ET.indent(mxfile, space='  ')
ET.ElementTree(mxfile).write(OUT, encoding='utf-8', xml_declaration=True)
check = ET.parse(OUT).getroot()
all_diagrams = check.findall('diagram')
assert len(all_diagrams) == 2
for page in all_diagrams:
    cells = page.findall('.//mxCell')
    vertices = {c.get('id') for c in cells if c.get('vertex') == '1'}
    assert all(c.get('source') in vertices and c.get('target') in vertices for c in cells if c.get('edge') == '1')
print(f'OK: {OUT} | diagrams={len(all_diagrams)}, workflow nodes={len(nodes)}, workflow edges={len(edges)}, size={OUT.stat().st_size} bytes')
