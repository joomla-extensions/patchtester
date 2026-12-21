# Creating a release
1. Run the `release.php -v=x.x.x` with the new version number
2. Revert the changes in the `manifest.xml` that are not related to the release
3. Run the `build.sh x.x.x` with the new version number
4. Copy the SHA384 from the `packages/checksums.json` file to the `manifest.xml`
5. Upload the generated files to the Github release

The Patch Tester is distributed as a package, `pkg_patchtester_x.x.x.zip`, which contains the component and the console plugin.
Updates are provided for the package (`<element>pkg_patchtester</element>`, `<type>package</type>`).

## Switching existing sites from the component to the package
Sites which installed a version before the package still look for updates of the component.
Until most sites have switched, add every release to the `manifest.xml` twice: once for the package,
and once for the component with the same package download, so these sites install the package as an update:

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

The package entry is the same with `<element>pkg_patchtester</element>`, `<type>package</type>` and `<client>site</client>`.
Packages are installed for the site, without `<client>site</client>` Joomla does not match the update with the installed package.
After the update the package removes the old update site of the component, so these sites only see the package updates.
