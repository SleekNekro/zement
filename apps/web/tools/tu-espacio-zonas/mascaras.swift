import AppKit
import CoreImage
import ImageIO
import UniformTypeIdentifiers
// uso: mascaras <superficies.json> <dir_objetos> <dir_salida> <ancho_mascara> <ancho_mapa>
// Por zona: polígono (evenodd) − exclusiones − lámpara − objetos de Vision (tree, escultura) ensanchados.
// Salidas: <id>.png (blanco con alfa = máscara, para CSS mask-image) y mapa.json (zona por celda, RLE).
let a = CommandLine.arguments
let spec = try! JSONSerialization.jsonObject(with: Data(contentsOf: URL(fileURLWithPath: a[1]))) as! [String: Any]
let W = 2400, H = 1800
func pt(_ p: [Double]) -> CGPoint { CGPoint(x: p[0] / 100 * Double(W), y: Double(H) - p[1] / 100 * Double(H)) }
func makeCtx() -> CGContext { CGContext(data: nil, width: W, height: H, bitsPerComponent: 8, bytesPerRow: W, space: CGColorSpaceCreateDeviceGray(), bitmapInfo: CGImageAlphaInfo.none.rawValue)! }
// Objetos de primer plano (unión), ensanchados 6 px para no dejar halo.
let objCtx = makeCtx()
objCtx.setFillColor(gray: 0, alpha: 1); objCtx.fill(CGRect(x: 0, y: 0, width: W, height: H))
let fm = FileManager.default
for f in try! fm.contentsOfDirectory(atPath: a[2]) where f.hasPrefix("objeto-") && f.hasSuffix(".png") && !f.contains("small") {
  let src = CGImageSourceCreateWithURL(URL(fileURLWithPath: "\(a[2])/\(f)") as CFURL, nil)!
  let img = CGImageSourceCreateImageAtIndex(src, 0, nil)!
  objCtx.setBlendMode(.lighten); objCtx.draw(img, in: CGRect(x: 0, y: 0, width: W, height: H))
}
let objImg = CIImage(cgImage: objCtx.makeImage()!).applyingFilter("CIMorphologyMaximum", parameters: ["inputRadius": 6]).cropped(to: CGRect(x: 0, y: 0, width: W, height: H))
let ci = CIContext()
let objDil = ci.createCGImage(objImg, from: objImg.extent, format: .L8, colorSpace: CGColorSpaceCreateDeviceGray())!
let zones = spec["zones"] as! [[String: Any]]
let excl = spec["exclude"] as! [[String: Any]]
let lamp = spec["lamp"] as! [String: Double]
let MW = Int(a[5])!, MH = MW * H / W
var map = [UInt8](repeating: 0, count: MW * MH)
for (zi, z) in zones.enumerated() {
  let id = z["id"] as! String
  let c = makeCtx()
  c.setFillColor(gray: 0, alpha: 1); c.fill(CGRect(x: 0, y: 0, width: W, height: H))
  let path = CGMutablePath()
  for o in z["outlines"] as! [[[Double]]] { path.addLines(between: o.map(pt)); path.closeSubpath() }
  c.addPath(path); c.setFillColor(gray: 1, alpha: 1); c.fillPath(using: .evenOdd)
  c.setFillColor(gray: 0, alpha: 1)
  // Exclusiones con borde nítido; las que llevan "feather" (px) se aplican después, difuminadas.
  for e in excl where e["feather"] == nil { let p = CGMutablePath(); p.addLines(between: (e["points"] as! [[Double]]).map(pt)); p.closeSubpath(); c.addPath(p); c.fillPath() }
  let lc = pt([lamp["cx"]!, lamp["cy"]!]); let rx = lamp["rx"]! / 100 * Double(W), ry = lamp["ry"]! / 100 * Double(H)
  c.fillEllipse(in: CGRect(x: lc.x - rx, y: lc.y - ry, width: 2 * rx, height: 2 * ry))
  // Quitar los objetos: donde el objeto es blanco, la zona pasa a negro.
  c.setBlendMode(.multiply)
  let inv = CIImage(cgImage: objDil).applyingFilter("CIColorInvert")
  c.draw(ci.createCGImage(inv, from: inv.extent, format: .L8, colorSpace: CGColorSpaceCreateDeviceGray())!, in: CGRect(x: 0, y: 0, width: W, height: H))
  for e in excl {
    guard let feather = e["feather"] as? Double else { continue }
    let fc = makeCtx()
    fc.setFillColor(gray: 0, alpha: 1); fc.fill(CGRect(x: 0, y: 0, width: W, height: H))
    let p = CGMutablePath(); p.addLines(between: (e["points"] as! [[Double]]).map(pt)); p.closeSubpath()
    fc.addPath(p); fc.setFillColor(gray: 1, alpha: 1); fc.fillPath()
    let blurred = CIImage(cgImage: fc.makeImage()!).clampedToExtent().applyingGaussianBlur(sigma: feather).applyingFilter("CIColorInvert").cropped(to: CGRect(x: 0, y: 0, width: W, height: H))
    c.draw(ci.createCGImage(blurred, from: blurred.extent, format: .L8, colorSpace: CGColorSpaceCreateDeviceGray())!, in: CGRect(x: 0, y: 0, width: W, height: H))
  }
  let zoneImg = c.makeImage()!
  // Máscara final: un pelo de suavizado en el borde y reducida al ancho pedido; blanco con alfa.
  let soft = CIImage(cgImage: zoneImg).applyingGaussianBlur(sigma: 1.2).cropped(to: CGRect(x: 0, y: 0, width: W, height: H))
  let OW = Int(a[4])!, OH = OW * H / W
  let scaled = soft.transformed(by: CGAffineTransform(scaleX: Double(OW) / Double(W), y: Double(OH) / Double(H)))
  let white = CIImage(color: .white).cropped(to: scaled.extent)
  let rgba = white.applyingFilter("CIBlendWithMask", parameters: [kCIInputBackgroundImageKey: CIImage(color: .clear).cropped(to: scaled.extent), kCIInputMaskImageKey: scaled])
  let out = ci.createCGImage(rgba, from: CGRect(x: 0, y: 0, width: OW, height: OH), format: .RGBA8, colorSpace: CGColorSpace(name: CGColorSpace.sRGB)!)!
  let dst = CGImageDestinationCreateWithURL(URL(fileURLWithPath: "\(a[3])/\(id).png") as CFURL, UTType.png.identifier as CFString, 1, nil)!
  CGImageDestinationAddImage(dst, out, nil); CGImageDestinationFinalize(dst)
  // Mapa de zonas para el ratón: celda = zona si más de la mitad de la celda es de esa zona.
  let small = CGContext(data: nil, width: MW, height: MH, bitsPerComponent: 8, bytesPerRow: MW, space: CGColorSpaceCreateDeviceGray(), bitmapInfo: CGImageAlphaInfo.none.rawValue)!
  small.interpolationQuality = .medium; small.draw(zoneImg, in: CGRect(x: 0, y: 0, width: MW, height: MH))
  let buf = small.data!.bindMemory(to: UInt8.self, capacity: MW * MH)
  for y in 0..<MH { for x in 0..<MW { if buf[y * MW + x] > 127 { map[y * MW + x] = UInt8(zi + 1) } } }
  print(id, "ok")
}
// RLE: «valor×cantidad» separados por comas, de arriba abajo y de izquierda a derecha.
var rle: [String] = []; var prev = map[0]; var n = 0
for v in map { if v == prev { n += 1 } else { rle.append("\(prev)x\(n)"); prev = v; n = 1 } }
rle.append("\(prev)x\(n)")
let json: [String: Any] = ["width": MW, "height": MH, "zones": zones.map { $0["id"] as! String }, "rle": rle.joined(separator: ",")]
try! JSONSerialization.data(withJSONObject: json, options: [.sortedKeys]).write(to: URL(fileURLWithPath: "\(a[3])/mapa.json"))
print("mapa", MW, "x", MH, "tramos", rle.count)
