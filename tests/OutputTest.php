<?php
// +----------------------------------------------------------------------
// | 图片输出（编码）测试
// +----------------------------------------------------------------------
// | 覆盖 Intervention 4.x「Image Output」章节的全部能力：
// | 扩展名 / Format / MIME / 路径 / 编码器对象编码，以及 EncodedImage
// | 的字符串、存盘、data uri、base64、stream、MIME 读取。
// +----------------------------------------------------------------------

namespace tests;

use hulang\Image;
use hulang\ImageKit;
use Intervention\Image\EncodedImage;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\Format;

class OutputTest extends TestCase
{
    /**
     * 解析二进制图片的 MIME
     *
     * @param string $binary 图片二进制
     * @return string MIME 类型
     */
    protected function mimeOf($binary)
    {
        $info = getimagesizefromstring($binary);

        return is_array($info) ? $info['mime'] : '';
    }

    public function testEncodeUsingFileExtension()
    {
        $image = Image::open($this->getJpeg());

        //指定扩展名：jpeg 源图转 webp
        $webp = $image->encodeUsingFileExtension('webp', 70);
        $this->assertIsString($webp);
        $this->assertEquals('image/webp', $this->mimeOf($webp));

        //不传扩展名：沿用源文件类型
        $this->assertEquals('image/jpeg', $this->mimeOf($image->encodeUsingFileExtension()));
    }

    public function testEncodeUsingFormat()
    {
        $image = Image::open($this->getJpeg());

        //Format 枚举
        $png = $image->encodeUsingFormat(Format::PNG);
        $this->assertEquals('image/png', $this->mimeOf($png));

        //字符串写法
        $this->assertEquals('image/jpeg', $this->mimeOf($image->encodeUsingFormat('jpg')));
    }

    public function testEncodeUsingMediaType()
    {
        $image = Image::open($this->getJpeg());

        $webp = $image->encodeUsingMediaType('image/webp', 60);
        $this->assertEquals('image/webp', $this->mimeOf($webp));

        $this->assertEquals('image/png', $this->mimeOf($image->encodeUsingMediaType('image/png')));
    }

    public function testEncodeUsingPath()
    {
        $image = Image::open($this->getJpeg());
        $path  = TEST_PATH . 'tmp/encode-path.avif';

        $avif = $image->encodeUsingPath($path, 60);
        $this->assertEquals('image/avif', $this->mimeOf($avif));

        //只取扩展名，不写文件
        $this->assertFileDoesNotExist($path);

        //没有扩展名时应抛 hulang 的异常
        $this->expectException(\hulang\image\Exception::class);
        $image->encodeUsingPath('no-extension');
    }

    public function testEncodeUsingEncoder()
    {
        $image = Image::open($this->getJpeg());

        $webp = $image->encodeUsingEncoder(new WebpEncoder(quality: 30, strip: true));
        $this->assertEquals('image/webp', $this->mimeOf($webp));
    }

    public function testEncodedObject()
    {
        $image = Image::open($this->getJpeg());

        $encoded = $image->encoded('webp', 50);
        $this->assertInstanceOf(EncodedImage::class, $encoded);
        $this->assertEquals('image/webp', $encoded->mediaType());

        //强转字符串就是二进制
        $this->assertEquals('image/webp', $this->mimeOf((string) $encoded));

        //编码对象自己也能存盘
        $pathname = TEST_PATH . 'tmp/encoded.webp';
        $encoded->save($pathname);
        $this->assertFileExists($pathname);
        @unlink($pathname);
    }

    public function testDataUri()
    {
        $image = Image::open($this->getJpeg());

        $uri = $image->dataUri('webp', 40);
        $this->assertStringStartsWith('data:image/webp;base64,', $uri);

        //解出来的数据仍是合法图片
        $binary = base64_decode(substr($uri, strlen('data:image/webp;base64,')));
        $this->assertEquals('image/webp', $this->mimeOf($binary));
    }

    public function testBase64()
    {
        $image = Image::open($this->getJpeg());

        $encoded = $image->base64('png');
        $this->assertIsString($encoded);
        $this->assertStringStartsNotWith('data:', $encoded);
        $this->assertEquals('image/png', $this->mimeOf(base64_decode($encoded)));
    }

    public function testStream()
    {
        $image = Image::open($this->getJpeg());

        $stream = $image->stream('webp', 40);
        $this->assertIsResource($stream);
        $this->assertEquals('image/webp', $this->mimeOf(stream_get_contents($stream)));
    }

    public function testEncodedMime()
    {
        $image = Image::open($this->getJpeg());

        //源文件 MIME 与编码后 MIME 要能区分
        $this->assertEquals('image/jpeg', $image->mime());
        $this->assertEquals('image/webp', $image->encodedMime('webp'));
    }

    public function testSaveOverwriteOriginal()
    {
        $pathname = TEST_PATH . 'tmp/overwrite.jpg';
        copy(TEST_PATH . 'images/test.jpg', $pathname);

        $image = Image::open($pathname);
        $image->thumb(100, 100)->save(null, 'jpg', 40);

        $this->assertEquals([100, 75], $image->size());
        $this->assertFileExists($pathname);

        @unlink($pathname);
    }

    public function testSaveWithOptions()
    {
        $image    = Image::open($this->getJpeg());
        $pathname = TEST_PATH . 'tmp/options-progressive.jpg';

        //编码参数透传：strip 去掉 EXIF，progressive 覆盖默认渐进设置
        $image->save($pathname, 'jpg', 60, true, ['strip' => true, 'progressive' => false]);

        $this->assertFileExists($pathname);
        $this->assertIsArray(getimagesize($pathname));

        @unlink($pathname);
    }

    public function testImageKitOutput()
    {
        $source = TEST_PATH . 'images/test.jpg';

        //编码类静态方法，参数顺序：源图 → 目标格式 → 质量 → 其它参数
        $this->assertEquals('image/png', $this->mimeOf(ImageKit::encodeUsingFormat($source, 'png')));
        $this->assertEquals('image/webp', $this->mimeOf(ImageKit::encodeUsingMediaType($source, 'image/webp')));
        $this->assertEquals('image/bmp', $this->mimeOf(ImageKit::encodeUsingPath($source, 'out.bmp')));
        $this->assertEquals('image/webp', $this->mimeOf(ImageKit::encodeUsingEncoder($source, new WebpEncoder(quality: 30))));
        $this->assertEquals('image/jpeg', $this->mimeOf(ImageKit::encode($source, 'jpg', 50, ['strip' => true])));

        $this->assertInstanceOf(EncodedImage::class, ImageKit::encoded($source, 'webp'));
        $this->assertStringStartsWith('data:image/webp;base64,', ImageKit::dataUri($source, 'webp'));
        $this->assertEquals('image/png', $this->mimeOf(base64_decode(ImageKit::base64($source, 'png'))));
        $this->assertIsResource(ImageKit::stream($source, 'webp'));
        $this->assertEquals('image/webp', ImageKit::encodedMime($source, 'webp'));
    }

    public function testBackwardCompatibleSignatures()
    {
        $image = Image::open($this->getJpeg());

        //旧签名 encode($type, $quality) 不变
        $this->assertEquals('image/jpeg', $this->mimeOf($image->encode('jpg', 50)));

        //旧签名 save($pathname, $type, $quality, $interlace) 不变
        $pathname = TEST_PATH . 'tmp/legacy-save.jpg';
        $image->thumb(120, 90)->save($pathname, 'jpg', 70, false);
        $this->assertFileExists($pathname);
        $this->assertEquals([120, 90], $image->size());

        @unlink($pathname);
    }
}
