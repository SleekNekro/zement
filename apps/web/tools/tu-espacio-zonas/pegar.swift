import Foundation
import CoreImage
import ImageIO
import UniformTypeIdentifiers
// uso: pegar <mascara_recorte.png> <x> <y> <W> <H> <cierre> <salida.png>
// Coloca la máscara de un recorte en una imagen W×H (x, y desde arriba) y cierra sus huecos.
let a = CommandLine.arguments
let m = CIImage(contentsOf: URL(fileURLWithPath: a[1]))!
let x = Double(a[2])!, y = Double(a[3])!, W = Double(a[4])!, H = Double(a[5])!, r = Double(a[6])!
let full = CGRect(x: 0, y: 0, width: W, height: H)
let placed = m.transformed(by: CGAffineTransform(translationX: x, y: H - y - m.extent.height))
  .composited(over: CIImage(color: .black).cropped(to: full))
  .applyingFilter("CIMorphologyMaximum", parameters: ["inputRadius": r])
  .applyingFilter("CIMorphologyMinimum", parameters: ["inputRadius": r]).cropped(to: full)
let ctx = CIContext()
let cg = ctx.createCGImage(placed, from: full, format: .L8, colorSpace: CGColorSpaceCreateDeviceGray())!
let dst = CGImageDestinationCreateWithURL(URL(fileURLWithPath: a[7]) as CFURL, UTType.png.identifier as CFString, 1, nil)!
CGImageDestinationAddImage(dst, cg, nil); CGImageDestinationFinalize(dst)
print("ok")
