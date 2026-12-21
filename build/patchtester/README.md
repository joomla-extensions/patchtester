# Creating a release
1. Run the `release.php -v=x.x.x` with the new version number
2. Revert the changes in the `manifest.xml` that are not related to the release
3. Run the `build.sh x.x.x` with the new version number
4. Copy the SHA384 from the `packages/checksums.json` file to the `manifest.xml`
5. Upload the generated files to the Github release

The Patch Tester is distributed as a package, `pkg_patchtester_x.x.x.zip`, which contains the component and the console plugin.
Each release gets one entry in the `manifest.xml`, for the package:

```xml
<update>
    <name>Joomla! Patch Tester</name>
    <description>Joomla! CMS Patch Tester</description>
    <element>pkg_patchtester</element>
    <type>package</type>
    <version>x.x.x</version>
    <client>site</client>
    <infourl title="Joomla! Patch Tester">https://github.com/joomla-extensions/patchtester/releases/tag/x.x.x</infourl>
    <downloads>
        <downloadurl type="full" format="zip">https://github.com/joomla-extensions/patchtester/releases/download/x.x.x/pkg_patchtester_x.x.x.zip</downloadurl>
    </downloads>
    <sha384>...</sha384>
    <tags>
        <tag>stable</tag>
    </tags>
    <targetplatform name="joomla" version="[56].[01234]" />
</update>
```

Packages are installed for the site: without `<client>site</client>` Joomla does not match the update with the installed package.

Upload the release files to GitHub before the `manifest.xml` is changed on `master`, installed sites read it from there.

## Switching existing sites from the component to the package
Sites which installed a version before the package look for updates of `com_patchtester`, not of the package.
For the **first release as a package only**, also add a bridge entry for the component, with the same package download:

```xml
<update>
    <name>Joomla! Patch Tester</name>
    <description>Joomla! CMS Patch Tester</description>
    <element>com_patchtester</element>
    <type>component</type>
    <version>x.x.x</version>
    <client>administrator</client>
    <infourl title="Joomla! Patch Tester">https://github.com/joomla-extensions/patchtester/releases/tag/x.x.x</infourl>
    <downloads>
        <downloadurl type="full" format="zip">https://github.com/joomla-extensions/patchtester/releases/download/x.x.x/pkg_patchtester_x.x.x.zip</downloadurl>
    </downloads>
    <sha384>...</sha384>
    <tags>
        <tag>stable</tag>
    </tags>
    <targetplatform name="joomla" version="[56].[01234]" />
</update>
```

Joomla offers this as an update of the component, but installs the package from the download, and the component becomes part of it.
The package then removes the old update site of the component, so from then on the site only looks for package updates.
Later releases only need the package entry. Keep the bridge entry in the `manifest.xml`: sites that are still on an older
component version find the package through it.
