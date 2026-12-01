import { crc32, deflateRawSync } from "node:zlib";

/** A minimal ZIP writer (deflate), enough to build a .docx at test time without a binary in the repo. */
function zip(files: Record<string, Buffer | string>): Buffer {
  const parts: Buffer[] = [];
  const central: Buffer[] = [];
  let offset = 0;
  for (const [name, content] of Object.entries(files)) {
    const data = Buffer.isBuffer(content) ? content : Buffer.from(content, "utf8");
    const packed = deflateRawSync(data);
    const nameBuf = Buffer.from(name, "utf8");
    const crc = crc32(data);
    const local = Buffer.alloc(30);
    local.writeUInt32LE(0x04034b50, 0);
    local.writeUInt16LE(20, 4); // version needed
    local.writeUInt16LE(0x0800, 6); // UTF-8 names
    local.writeUInt16LE(8, 8); // deflate
    local.writeUInt32LE(crc, 14);
    local.writeUInt32LE(packed.length, 18);
    local.writeUInt32LE(data.length, 22);
    local.writeUInt16LE(nameBuf.length, 26);
    parts.push(local, nameBuf, packed);
    const entry = Buffer.alloc(46);
    entry.writeUInt32LE(0x02014b50, 0);
    entry.writeUInt16LE(20, 4);
    entry.writeUInt16LE(20, 6);
    entry.writeUInt16LE(0x0800, 8);
    entry.writeUInt16LE(8, 10);
    entry.writeUInt32LE(crc, 16);
    entry.writeUInt32LE(packed.length, 20);
    entry.writeUInt32LE(data.length, 24);
    entry.writeUInt16LE(nameBuf.length, 28);
    entry.writeUInt32LE(offset, 42);
    central.push(entry, nameBuf);
    offset += local.length + nameBuf.length + packed.length;
  }
  const centralBuf = Buffer.concat(central);
  const end = Buffer.alloc(22);
  end.writeUInt32LE(0x06054b50, 0);
  end.writeUInt16LE(Object.keys(files).length, 8);
  end.writeUInt16LE(Object.keys(files).length, 10);
  end.writeUInt32LE(centralBuf.length, 12);
  end.writeUInt32LE(offset, 16);
  return Buffer.concat([...parts, centralBuf, end]);
}

const PNG_1X1 = Buffer.from(
  "iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==",
  "base64",
);
const NS =
  'xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" ' +
  'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" ' +
  'xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing" ' +
  'xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" ' +
  'xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture"';

const esc = (t: string) => t.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");
const run = (text: string, bold = false) =>
  `<w:r>${bold ? "<w:rPr><w:b/></w:rPr>" : ""}<w:t xml:space="preserve">${esc(text)}</w:t></w:r>`;
const para = (style: string | null, ...inner: string[]) =>
  `<w:p>${style ? `<w:pPr><w:pStyle w:val="${style}"/></w:pPr>` : ""}${inner.join("")}</w:p>`;
const item = (numId: number, text: string) =>
  `<w:p><w:pPr><w:pStyle w:val="ListParagraph"/><w:numPr><w:ilvl w:val="0"/><w:numId w:val="${numId}"/></w:numPr></w:pPr>${run(text)}</w:p>`;
const style = (id: string, name: string) =>
  `<w:style w:type="paragraph" w:styleId="${id}"><w:name w:val="${name}"/></w:style>`;
const abstractNum = (id: number, fmt: string) =>
  `<w:abstractNum w:abstractNumId="${id}"><w:lvl w:ilvl="0"><w:start w:val="1"/><w:numFmt w:val="${fmt}"/><w:lvlText w:val="%1"/></w:lvl></w:abstractNum>`;
const rel = (id: string, type: string, target: string, external = false) =>
  `<Relationship Id="${id}" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/${type}" Target="${target}"${external ? ' TargetMode="External"' : ""}/>`;

const IMAGE =
  '<w:p><w:r><w:drawing><wp:inline><wp:extent cx="9525" cy="9525"/><wp:docPr id="1" name="p"/><a:graphic>' +
  '<a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture"><pic:pic><pic:nvPicPr>' +
  '<pic:cNvPr id="1" name="p"/><pic:cNvPicPr/></pic:nvPicPr><pic:blipFill><a:blip r:embed="rId4"/></pic:blipFill>' +
  "<pic:spPr/></pic:pic></a:graphicData></a:graphic></wp:inline></w:drawing></w:r></w:p>";

/**
 * A document with a Title, Heading 1 and 2, a paragraph with bold and a link, a link that is not
 * http(s) or mailto, a bulleted and a numbered list, a quote, one table and one image.
 */
export function sampleDocx(): Buffer {
  return packDocx(SAMPLE_BODY);
}

/** Text that would run script if anything ever inserted it as HTML, or turned it into a live link. */
export const HOSTILE_TEXTS = [
  "<script>window.__pwn=1</script>",
  '<img src=x onerror="window.__pwn=2">',
  "[x](javascript:window.__pwn=3)",
];
export function hostileDocx(): Buffer {
  return packDocx(
    [
      ...HOSTILE_TEXTS.map((t) => para(null, run(t))),
      para(null, run("Pulsa "), '<w:hyperlink r:id="rId5">' + run("aquí") + "</w:hyperlink>"),
      para(null, run("Negrita con ** dentro: "), run("a**b", true)),
    ].join(""),
  );
}

const SAMPLE_BODY = (() => {
  const body = [
    para("Title", run("Guía de prueba")),
    para("Heading1", run("Primera sección")),
    para(null, run("Texto con "), run("negrita", true), run(" y un "), '<w:hyperlink r:id="rId3">' + run("enlace") + "</w:hyperlink>"),
    para(null, run("Mira esto "), '<w:hyperlink r:id="rId5">' + run("aquí") + "</w:hyperlink>"),
    item(1, "Uno"),
    item(1, "Dos"),
    item(2, "Primero"),
    item(2, "Segundo"),
    para("Heading2", run("Apartado")),
    para("Quote", run("Una cita")),
    "<w:tbl><w:tr><w:tc><w:p><w:r><w:t>celda</w:t></w:r></w:p></w:tc></w:tr></w:tbl>",
    IMAGE,
  ].join("");
  return body;
})();

function packDocx(body: string): Buffer {
  const relsHead = '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
  return zip({
    "[Content_Types].xml":
      '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">' +
      '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>' +
      '<Default Extension="xml" ContentType="application/xml"/><Default Extension="png" ContentType="image/png"/>' +
      '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>' +
      '<Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>' +
      '<Override PartName="/word/numbering.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.numbering+xml"/></Types>',
    "_rels/.rels": relsHead + rel("rId1", "officeDocument", "word/document.xml") + "</Relationships>",
    "word/_rels/document.xml.rels":
      relsHead +
      rel("rId1", "styles", "styles.xml") +
      rel("rId2", "numbering", "numbering.xml") +
      rel("rId3", "hyperlink", "https://example.com/", true) +
      rel("rId4", "image", "media/image1.png") +
      rel("rId5", "hyperlink", "javascript:alert(1)", true) +
      "</Relationships>",
    "word/styles.xml":
      `<?xml version="1.0" encoding="UTF-8"?><w:styles ${NS}>` +
      style("Title", "Title") + style("Heading1", "heading 1") + style("Heading2", "heading 2") +
      style("Quote", "Quote") + style("ListParagraph", "List Paragraph") + "</w:styles>",
    "word/numbering.xml":
      `<?xml version="1.0" encoding="UTF-8"?><w:numbering ${NS}>` +
      abstractNum(0, "bullet") + abstractNum(1, "decimal") +
      '<w:num w:numId="1"><w:abstractNumId w:val="0"/></w:num><w:num w:numId="2"><w:abstractNumId w:val="1"/></w:num></w:numbering>',
    "word/media/image1.png": PNG_1X1,
    "word/document.xml": `<?xml version="1.0" encoding="UTF-8"?><w:document ${NS}><w:body>${body}</w:body></w:document>`,
  });
}
