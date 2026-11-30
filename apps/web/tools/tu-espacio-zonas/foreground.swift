import Foundation
import Vision
import CoreImage
import ImageIO
import UniformTypeIdentifiers
// uso: foreground <foto> <dir_salida>  → una máscara PNG por objeto de primer plano + resumen
let a = CommandLine.arguments
let url = URL(fileURLWithPath: a[1])
let handler = VNImageRequestHandler(url: url)
let req = VNGenerateForegroundInstanceMaskRequest()
try handler.perform([req])
guard let obs = req.results?.first else { print("sin resultados"); exit(0) }
print("instancias:", obs.allInstances.count)
let ctx = CIContext()
for idx in obs.allInstances {
  let buf = try obs.generateScaledMaskForImage(forInstances: IndexSet(integer: idx), from: handler)
  let ci = CIImage(cvPixelBuffer: buf)
  let cg = ctx.createCGImage(ci, from: ci.extent)!
  let out = URL(fileURLWithPath: "\(a[2])/objeto-\(idx).png")
  let dst = CGImageDestinationCreateWithURL(out as CFURL, UTType.png.identifier as CFString, 1, nil)!
  CGImageDestinationAddImage(dst, cg, nil); CGImageDestinationFinalize(dst)
  print("objeto \(idx): \(Int(ci.extent.width))x\(Int(ci.extent.height))")
}
