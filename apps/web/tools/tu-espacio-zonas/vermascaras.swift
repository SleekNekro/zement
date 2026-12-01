import AppKit
// uso: vermascaras <foto> <dir_mascaras> <salida.jpg> ancho
let a = CommandLine.arguments
let photo = NSImage(contentsOfFile: a[1])!
let W = Double(a[4])!, H = W * Double(photo.size.height) / Double(photo.size.width)
let rep = NSBitmapImageRep(bitmapDataPlanes: nil, pixelsWide: Int(W), pixelsHigh: Int(H), bitsPerSample: 8, samplesPerPixel: 4, hasAlpha: true, isPlanar: false, colorSpaceName: .deviceRGB, bytesPerRow: 0, bitsPerPixel: 0)!
NSGraphicsContext.current = NSGraphicsContext(bitmapImageRep: rep)
let r = NSRect(x: 0, y: 0, width: W, height: H)
photo.draw(in: r)
let tints: [(String, NSColor)] = [("pared-izquierda", .systemRed), ("pared-piedra", .systemOrange), ("pared-derecha", .systemBlue), ("suelo", .systemGreen)]
for (id, color) in tints {
  let m = NSImage(contentsOfFile: "\(a[2])/\(id).png")!
  let layer = NSImage(size: r.size); layer.lockFocus()
  color.withAlphaComponent(0.45).setFill(); r.fill()
  m.draw(in: r, from: .zero, operation: .destinationIn, fraction: 1)
  layer.unlockFocus()
  layer.draw(in: r)
}
try! rep.representation(using: .jpeg, properties: [.compressionFactor: 0.85])!.write(to: URL(fileURLWithPath: a[3]))
