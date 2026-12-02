import Foundation
import Vision
import CoreImage
import CoreImage.CIFilterBuiltins
let args = CommandLine.arguments
let input = URL(fileURLWithPath: args[1]); let output = URL(fileURLWithPath: args[2])
let ci = CIImage(contentsOf: input, options: [.applyOrientationProperty: true])!
let handler = VNImageRequestHandler(ciImage: ci)
let req = VNGenerateForegroundInstanceMaskRequest()
try handler.perform([req])
guard let obs = req.results?.first else { print("sin resultado"); exit(1) }
print("instancias:", obs.allInstances.count)
let buf = try obs.generateMaskedImage(ofInstances: obs.allInstances, from: handler, croppedToInstancesExtent: false)
let out = CIImage(cvPixelBuffer: buf)
let ctx = CIContext()
try ctx.writePNGRepresentation(of: out, to: output, format: .RGBA8, colorSpace: CGColorSpace(name: CGColorSpace.sRGB)!)
